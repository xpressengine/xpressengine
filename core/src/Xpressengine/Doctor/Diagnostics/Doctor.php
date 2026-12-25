<?php

/**
 * Class Doctor
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Doctor\Diagnostics;

use ErrorException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Throwable;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operator;

/**
 * Class Doctor
 *
 * @category    Doctor
 * @package     Xpressengine\Doctor\Diagnostics
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class Doctor
{
    private const string MINIMUM_PHP_VERSION = '8.3.0';

    private const int MINIMUM_FREE_DISK_SPACE_BYTES = 157_286_400;

    private const string PLUGIN_REPOSITORY_PROBE_URL = 'https://store.xehub.io';

    private const string RELEASE_SERVER_PROBE_URL = 'https://start.xpressengine.io/download/versions.txt';

    private const int NETWORK_PROBE_TIMEOUT_SECONDS = 5;

    private const array REQUIRED_EXTENSIONS = [
        'PDO',
        'bcmath',
        'curl',
        'fileinfo',
        'gd',
        'iconv',
        'json',
        'libxml',
        'mbstring',
        'openssl',
        'simplexml',
        'zip',
    ];

    public function __construct(
        private Application $application,
        private Filesystem $filesystem,
        private DatabaseManager $databaseManager,
    ) {
    }

    /**
     * @throws ErrorException When Laravel converts a filesystem warning during inspection.
     */
    public function inspect(
        bool $checkDatabase = true,
        bool $checkPluginRepository = false,
        bool $checkReleaseServer = false,
        bool $checkDiskSpace = false,
        bool $checkDatabaseEngine = false,
        array $additionalDiskPaths = [],
        ?Operator $operator = null,
    ): DoctorReport {
        $checks = [
            $this->checkPhpVersion(),
            ...$this->checkExtensions(),
            $this->checkGdFunctions(),
            ...$this->checkWritablePaths(),
            $this->checkVendorAutoload(),
            $this->checkApplicationKey(),
            $this->checkInstalledMarker(),
        ];

        // Only the standalone diagnostic should reload state, not a worker's preflight.
        if ($operator !== null) {
            $checks[] = $this->checkOperation($operator);
        }

        if ($checkDiskSpace) {
            $paths = [$this->application->basePath(), ...$additionalDiskPaths];
            $directories = [];

            foreach ($paths as $path) {
                while (! is_dir($path) && dirname($path) !== $path) {
                    $path = dirname($path);
                }
                $directory = realpath($path) ?: $path;

                if (! isset($directories[$directory])) {
                    $checks[] = $this->checkDiskSpace($directory);
                    $directories[$directory] = true;
                }
            }
        }

        if ($checkPluginRepository) {
            $checks[] = $this->checkExternalEndpoint(
                checkName: 'Plugin repository connectivity',
                endpointUrl: self::PLUGIN_REPOSITORY_PROBE_URL,
            );
        }

        if ($checkReleaseServer) {
            $checks[] = $this->checkExternalEndpoint(
                checkName: 'Release server connectivity',
                endpointUrl: self::RELEASE_SERVER_PROBE_URL,
            );
        }
        $checks[] = $checkDatabase
            ? $this->checkDatabaseConnection()
            : new DoctorCheck(
                name: 'Database connection',
                status: DoctorStatus::Skipped,
                detail: 'Database connection check was skipped by option.',
            );

        if ($checkDatabase && $checkDatabaseEngine) {
            $checks[] = $this->checkDatabaseEngine();
        } elseif ($checkDatabaseEngine) {
            $checks[] = new DoctorCheck(
                name: 'Database engine',
                status: DoctorStatus::Skipped,
                detail: 'Database engine check was skipped because the database connection check is disabled.',
            );
        }

        return new DoctorReport($checks);
    }

    private function checkOperation(Operator $operator): DoctorCheck
    {
        $state = $operator->status();
        $context = [
            'id' => $state['id'],
            'type' => $state['type'],
            'status' => $state['status'],
            'process' => $state['process'],
            'locked' => $state['locked'],
            'recoverable' => $state['recoverable'],
            'recovered' => $state['recovered'],
        ];

        if ($state['diagnostic']) {
            return new DoctorCheck(
                name: 'Operation',
                status: DoctorStatus::Error,
                detail: $state['recovery_reason'],
                recommendation: 'Run php artisan xe:operation:status and check storage permissions.',
                context: $context,
            );
        }

        $detail = match (true) {
            $state['recovered'] => 'Operation already recovered.',
            $state['type'] === null && ! $state['locked'] => 'No operation recorded.',
            default => sprintf(
                '%s: %s (process: %s).',
                $state['type'] ?? 'Operation',
                $state['status'],
                $state['process']
            ),
        };

        $needsAttention = ! $state['recovered'] && (
            in_array($state['status'], ['failed', 'expired'], true)
            || ($state['status'] === 'unknown' && ($state['locked'] || $state['type'] !== null))
            || ($state['locked'] && $state['process'] !== 'running')
        );

        $recommendation = null;

        if ($needsAttention) {
            $recommendation = "php artisan xe:operation:status\nphp artisan xe:operation:log\n"
                .($state['recoverable']
                    ? 'After review: php artisan xe:operation:reset '.$state['id']
                    : $state['recovery_reason']);
        }

        return new DoctorCheck(
            name: 'Operation',
            status: $needsAttention ? DoctorStatus::Warning : DoctorStatus::Ok,
            detail: $detail,
            recommendation: $recommendation,
            context: $context,
        );
    }

    private function checkPhpVersion(): DoctorCheck
    {
        if (version_compare(PHP_VERSION, self::MINIMUM_PHP_VERSION, '>=')) {
            return new DoctorCheck(
                name: 'PHP version',
                status: DoctorStatus::Ok,
                detail: sprintf(
                    'PHP %s satisfies XE minimum %s.',
                    PHP_VERSION,
                    self::MINIMUM_PHP_VERSION
                ),
                context: [
                    'version' => PHP_VERSION,
                    'minimum' => self::MINIMUM_PHP_VERSION,
                ],
            );
        }

        return new DoctorCheck(
            name: 'PHP version',
            status: DoctorStatus::Error,
            detail: sprintf(
                'PHP %s is lower than XE minimum %s.',
                PHP_VERSION,
                self::MINIMUM_PHP_VERSION
            ),
            recommendation: sprintf('Run XE with PHP %s or newer.', self::MINIMUM_PHP_VERSION),
            context: [
                'version' => PHP_VERSION,
                'minimum' => self::MINIMUM_PHP_VERSION,
            ],
        );
    }

    private function checkExtensions(): array
    {
        $checks = [];

        foreach (self::REQUIRED_EXTENSIONS as $extension) {
            $checks[] = extension_loaded($extension)
                ? new DoctorCheck(
                    name: sprintf('PHP extension: %s', $extension),
                    status: DoctorStatus::Ok,
                    detail: sprintf('%s extension is loaded.', $extension),
                )
                : new DoctorCheck(
                    name: sprintf('PHP extension: %s', $extension),
                    status: DoctorStatus::Error,
                    detail: sprintf('%s extension is missing.', $extension),
                    recommendation: sprintf('Install and enable the PHP %s extension.', $extension),
                );
        }
        $checks[] = $this->checkPdoDriver();

        return $checks;
    }

    private function checkPdoDriver(): DoctorCheck
    {
        if (extension_loaded('pdo_mysql') || extension_loaded('pdo_cubrid')) {
            return new DoctorCheck(
                name: 'PDO database driver',
                status: DoctorStatus::Ok,
                detail: 'At least one XE-supported PDO driver is loaded.',
                context: [
                    'pdo_mysql' => extension_loaded('pdo_mysql'),
                    'pdo_cubrid' => extension_loaded('pdo_cubrid'),
                ],
            );
        }

        return new DoctorCheck(
            name: 'PDO database driver',
            status: DoctorStatus::Error,
            detail: 'Neither pdo_mysql nor pdo_cubrid is loaded.',
            recommendation: 'Install pdo_mysql for MySQL/MariaDB or pdo_cubrid for CUBRID.',
        );
    }

    private function checkGdFunctions(): DoctorCheck
    {
        if (! extension_loaded('gd')) {
            return new DoctorCheck(
                name: 'GD image functions',
                status: DoctorStatus::Skipped,
                detail: 'GD image format support was skipped because the gd extension is missing.',
            );
        }

        $types = imagetypes();
        $missing = [];

        if (($types & IMG_JPG) === 0) {
            $missing[] = 'jpeg';
        }

        if (($types & IMG_PNG) === 0) {
            $missing[] = 'png';
        }

        if (($types & IMG_GIF) === 0) {
            $missing[] = 'gif';
        }

        if ($missing === []) {
            return new DoctorCheck(
                name: 'GD image functions',
                status: DoctorStatus::Ok,
                detail: 'Required GD image functions are available.',
            );
        }

        return new DoctorCheck(
            name: 'GD image functions',
            status: DoctorStatus::Error,
            detail: 'Some required GD image functions are missing.',
            recommendation: 'Install GD with JPEG, PNG, and GIF support enabled.',
            context: ['missing' => $missing],
        );
    }

    private function checkWritablePaths(): array
    {
        $environment = (string) config('app.env', 'production');
        $paths = [
            'storage' => $this->application->storagePath(),
            'bootstrap/cache' => $this->application->bootstrapPath('cache'),
            sprintf(
                'config/%s',
                $environment
            ) => $this->application->basePath(sprintf(
                'config/%s',
                $environment
            )),
        ];
        $checks = [];

        foreach ($paths as $name => $path) {
            $exists = $this->filesystem->isDirectory($path);
            $creatableConfig = str_starts_with($name, 'config/') && ! $exists
                && ! $this->filesystem->exists($path) && ! is_link($path)
                && $this->filesystem->isDirectory(dirname($path))
                && $this->filesystem->isWritable(dirname($path));
            $writable = ($exists && $this->filesystem->isWritable($path)) || $creatableConfig;
            $checks[] = new DoctorCheck(
                name: sprintf('Writable path: %s', $name),
                status: $writable ? DoctorStatus::Ok : DoctorStatus::Error,
                detail: $path.($creatableConfig ? ' can be created.' : ($writable ? ' is writable.' : ' is not writable or does not exist.')),
                recommendation: $writable ? null : sprintf(
                    'Create %s and grant write permission to the web/CLI user.',
                    $path
                ),
            );
        }

        return $checks;
    }

    private function checkVendorAutoload(): DoctorCheck
    {
        $path = $this->application->basePath('vendor/autoload.php');

        if ($this->filesystem->isFile($path)) {
            return new DoctorCheck(
                name: 'Composer autoload',
                status: DoctorStatus::Ok,
                detail: 'vendor/autoload.php exists.',
            );
        }

        return new DoctorCheck(
            name: 'Composer autoload',
            status: DoctorStatus::Error,
            detail: 'vendor/autoload.php is missing.',
            recommendation: 'Run composer install before installing or operating XE.',
        );
    }

    private function checkApplicationKey(): DoctorCheck
    {
        $key = (string) config('app.key', '');

        if ($key !== '') {
            return new DoctorCheck(
                name: 'Application key',
                status: DoctorStatus::Ok,
                detail: 'APP_KEY is configured.',
            );
        }

        return new DoctorCheck(
            name: 'Application key',
            status: DoctorStatus::Warning,
            detail: 'APP_KEY is not configured.',
            recommendation: 'Set APP_KEY before serving encrypted sessions or cookies.',
        );
    }

    private function checkInstalledMarker(): DoctorCheck
    {
        $path = $this->application->storagePath('app/installed');

        if (! $this->filesystem->exists($path)) {
            return new DoctorCheck(
                name: 'XE installed marker',
                status: DoctorStatus::Warning,
                detail: 'XE is not marked as installed.',
                recommendation: 'Run php artisan xe:install after requirements pass.',
                context: ['path' => $path],
            );
        }

        $version = trim((string) $this->filesystem->get($path));

        if ($version === '') {
            return new DoctorCheck(
                name: 'XE installed marker',
                status: DoctorStatus::Warning,
                detail: 'XE installed marker exists but has no version.',
                recommendation: 'Rewrite the installed marker through xe:install or xe:update.',
                context: ['path' => $path],
            );
        }

        return new DoctorCheck(
            name: 'XE installed marker',
            status: DoctorStatus::Ok,
            detail: sprintf(
                'XE installed version is %s.',
                $version,
            ),
            context: [
                'version' => $version,
                'path' => $path,
            ],
        );
    }

    private function checkDiskSpace(string $path): DoctorCheck
    {
        $freeBytes = @disk_free_space($path);

        if (! is_numeric($freeBytes)) {
            return new DoctorCheck(
                name: 'Disk free space',
                status: DoctorStatus::Warning,
                detail: sprintf(
                    'Could not determine free disk space for %s.',
                    $path,
                ),
                recommendation: 'Verify that the project filesystem has enough free space for install/update work.',
                context: ['path' => $path],
            );
        }

        $minimumBytes = self::MINIMUM_FREE_DISK_SPACE_BYTES;

        if ($freeBytes >= $minimumBytes) {
            return new DoctorCheck(
                name: 'Disk free space',
                status: DoctorStatus::Ok,
                detail: sprintf(
                    'Free disk space is %d MB at %s (minimum %d MB).',
                    (int) floor($freeBytes / 1_048_576),
                    $path,
                    (int) floor($minimumBytes / 1_048_576),
                ),
                context: [
                    'free_bytes' => $freeBytes,
                    'path' => $path,
                ],
            );
        }

        return new DoctorCheck(
            name: 'Disk free space',
            status: DoctorStatus::Error,
            detail: sprintf(
                'Free disk space is %d MB at %s, below the minimum %d MB.',
                (int) floor($freeBytes / 1_048_576),
                $path,
                (int) floor($minimumBytes / 1_048_576),
            ),
            recommendation: 'Free additional disk space before running install or update.',
            context: [
                'free_bytes' => $freeBytes,
                'path' => $path,
            ],
        );
    }

    private function checkExternalEndpoint(string $checkName, string $endpointUrl): DoctorCheck
    {
        if (! extension_loaded('curl')) {
            return new DoctorCheck(
                name: $checkName,
                status: DoctorStatus::Skipped,
                detail: 'External connectivity check was skipped because the curl extension is missing.',
            );
        }

        $curlHandle = curl_init($endpointUrl);

        if ($curlHandle === false) {
            return new DoctorCheck(
                name: $checkName,
                status: DoctorStatus::Error,
                detail: sprintf(
                    'Failed to initialize curl for %s.',
                    $endpointUrl,
                ),
                recommendation: 'Check the PHP curl extension and CLI runtime configuration.',
                context: ['url' => $endpointUrl],
            );
        }

        curl_setopt_array($curlHandle, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => self::NETWORK_PROBE_TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => self::NETWORK_PROBE_TIMEOUT_SECONDS,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        $responseBody = curl_exec($curlHandle);
        $httpStatusCode = curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE);
        $curlErrorMessage = curl_error($curlHandle);
        curl_close($curlHandle);

        if (
            $responseBody !== false
            && $httpStatusCode >= 200
            && $httpStatusCode < 400
        ) {
            return new DoctorCheck(
                name: $checkName,
                status: DoctorStatus::Ok,
                detail: sprintf(
                    'HTTPS request to %s succeeded with status %d.',
                    $endpointUrl,
                    $httpStatusCode,
                ),
                context: [
                    'url' => $endpointUrl,
                    'status' => $httpStatusCode,
                ],
            );
        }

        return new DoctorCheck(
            name: $checkName,
            status: DoctorStatus::Error,
            detail: sprintf(
                'HTTPS request to %s failed%s.',
                $endpointUrl,
                $curlErrorMessage !== '' ? sprintf(
                    ': %s',
                    $curlErrorMessage
                ) : sprintf(
                    ' with status %d',
                    $httpStatusCode
                ),
            ),
            recommendation: 'Check hosting firewall rules, outbound HTTPS access, DNS resolution, and repository availability.',
            context: [
                'url' => $endpointUrl,
                'status' => $httpStatusCode,
                'error' => $curlErrorMessage,
            ],
        );
    }

    private function checkDatabaseConnection(): DoctorCheck
    {
        $connection = (string) config('database.default', 'mysql');

        try {
            $this->databaseManager->connection($connection)->getPdo();

            return new DoctorCheck(
                name: 'Database connection',
                status: DoctorStatus::Ok,
                detail: sprintf(
                    'Database connection [%s] is available.',
                    $connection,
                ),
                context: ['connection' => $connection],
            );
        } catch (Throwable $throwable) {
            return new DoctorCheck(
                name: 'Database connection',
                status: DoctorStatus::Error,
                detail: sprintf(
                    'Database connection [%s] failed: %s',
                    $connection,
                    $throwable->getMessage(),
                ),
                recommendation: 'Check DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, and the matching PDO driver.',
                context: ['connection' => $connection],
            );
        }
    }

    private function checkDatabaseEngine(): DoctorCheck
    {
        $connection = (string) config('database.default', 'mysql');

        try {
            $database = $this->databaseManager->connection($connection);

            if (! in_array($database->getDriverName(), [
                'mysql',
                'mariadb',
            ], true)) {
                return new DoctorCheck(
                    name: 'Database engine',
                    status: DoctorStatus::Skipped,
                    detail: 'InnoDB is only required for MySQL/MariaDB.',
                    context: ['connection' => $connection],
                );
            }

            $engineRows = $database->select('SHOW ENGINES');
        } catch (Throwable $throwable) {
            return new DoctorCheck(
                name: 'Database engine',
                status: DoctorStatus::Error,
                detail: sprintf(
                    'Database engine check failed: %s',
                    $throwable->getMessage(),
                ),
                recommendation: 'Check whether the current database user can query engine metadata.',
                context: ['connection' => $connection],
            );
        }

        foreach ($engineRows as $engineRow) {
            $engineName = strtoupper((string) ($engineRow->Engine ?? $engineRow->engine ?? ''));

            if ($engineName !== 'INNODB') {
                continue;
            }

            $support = strtoupper((string) ($engineRow->Support ?? $engineRow->support ?? ''));

            if (in_array($support, [
                'YES',
                'DEFAULT',
            ], true)) {
                return new DoctorCheck(
                    name: 'Database engine',
                    status: DoctorStatus::Ok,
                    detail: sprintf(
                        'InnoDB support is available (%s).',
                        $support,
                    ),
                    context: [
                        'connection' => $connection,
                        'support' => $support,
                    ],
                );
            }

            return new DoctorCheck(
                name: 'Database engine',
                status: DoctorStatus::Error,
                detail: sprintf(
                    'InnoDB support is unavailable (%s).',
                    $support === '' ? 'UNKNOWN' : $support,
                ),
                recommendation: 'Enable InnoDB in the database server before installing or updating XE.',
                context: [
                    'connection' => $connection,
                    'support' => $support,
                ],
            );
        }

        return new DoctorCheck(
            name: 'Database engine',
            status: DoctorStatus::Error,
            detail: 'InnoDB engine was not found in the database engine list.',
            recommendation: 'Enable InnoDB in the database server before installing or updating XE.',
            context: ['connection' => $connection],
        );
    }
}
