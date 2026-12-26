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
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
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

    /**
     * XE 설치 및 업데이트 전에 확인하는 최소 디스크 여유 공간(150 MiB).
     */
    private const int MINIMUM_FREE_DISK_SPACE_BYTES = 157_286_400;

    /**
     * 플러그인 저장소에 HTTPS로 접속할 수 있는지 확인하는 주소.
     */
    private const string PLUGIN_REPOSITORY_PROBE_URL = 'https://store.xehub.io';

    /**
     * XE 릴리스 서버의 버전 목록에 HTTPS로 접근할 수 있는지 확인하는 주소.
     */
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

    /**
     * 실제 애플리케이션 경로와 데이터베이스 설정을 점검에 사용한다.
     */
    public function __construct(
        private Application $application,
        private Filesystem $filesystem,
        private DatabaseManager $databaseManager,
        private ClientInterface $httpClient = new Client,
    ) {
    }

    /**
     * 기본 실행 환경과 선택한 추가 항목을 점검해 보고서로 반환한다.
     *
     * @param array<int, string> $additionalDiskPaths 디스크 여유 공간을 추가로 확인할 경로
     * @param Operator|null $operator 작업 상태를 함께 점검할 때만 전달한다.
     *
     * @throws ErrorException Laravel이 파일 시스템 경고를 예외로 변환한 경우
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

        // 실행 중인 작업의 사전 점검에서는 상태 파일을 다시 읽지 않는다.
        if ($operator !== null) {
            $checks[] = $this->checkOperation($operator);
        }

        if ($checkDiskSpace) {
            $checkedDirectories = [];

            foreach ([$this->application->basePath(), ...$additionalDiskPaths] as $path) {
                $directory = $this->resolveDiskCheckDirectory($path);

                if (isset($checkedDirectories[$directory])) {
                    continue;
                }

                $checks[] = $this->checkDiskSpace($directory);
                $checkedDirectories[$directory] = true;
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

    /**
     * 현재 PHP 버전이 XE의 최소 요구 버전을 충족하는지 확인한다.
     */
    private function checkPhpVersion(): DoctorCheck
    {
        $supported = version_compare(PHP_VERSION, self::MINIMUM_PHP_VERSION, '>=');

        $recommendation = null;

        if (! $supported) {
            $recommendation = sprintf(
                'Run XE with PHP %s or newer.',
                self::MINIMUM_PHP_VERSION,
            );
        }

        return new DoctorCheck(
            name: 'PHP version',
            status: $supported ? DoctorStatus::Ok : DoctorStatus::Error,
            detail: sprintf(
                $supported
                    ? 'PHP %s satisfies XE minimum %s.'
                    : 'PHP %s is lower than XE minimum %s.',
                PHP_VERSION,
                self::MINIMUM_PHP_VERSION,
            ),
            recommendation: $recommendation,
            context: [
                'version' => PHP_VERSION,
                'minimum' => self::MINIMUM_PHP_VERSION,
            ],
        );
    }

    /**
     * 필수 확장 모듈과 지원하는 PDO 드라이버를 점검한다.
     *
     * @return list<DoctorCheck>
     */
    private function checkExtensions(): array
    {
        $checks = [];

        foreach (self::REQUIRED_EXTENSIONS as $extension) {
            $loaded = extension_loaded($extension);
            $recommendation = null;

            if (! $loaded) {
                $recommendation = sprintf('Install and enable the PHP %s extension.', $extension);
            }

            $checks[] = new DoctorCheck(
                name: sprintf('PHP extension: %s', $extension),
                status: $loaded ? DoctorStatus::Ok : DoctorStatus::Error,
                detail: sprintf('%s extension is %s.', $extension, $loaded ? 'loaded' : 'missing'),
                recommendation: $recommendation,
            );
        }

        $checks[] = $this->checkPdoDriver();

        return $checks;
    }

    /**
     * MySQL 또는 CUBRID용 PDO 드라이버가 하나 이상 로드되었는지 확인한다.
     */
    private function checkPdoDriver(): DoctorCheck
    {
        $mysql = extension_loaded('pdo_mysql');
        $cubrid = extension_loaded('pdo_cubrid');
        $loaded = $mysql || $cubrid;
        $recommendation = null;

        if (! $loaded) {
            $recommendation = 'Install pdo_mysql for MySQL/MariaDB or pdo_cubrid for CUBRID.';
        }

        return new DoctorCheck(
            name: 'PDO database driver',
            status: $loaded ? DoctorStatus::Ok : DoctorStatus::Error,
            detail: $loaded
                ? 'At least one XE-supported PDO driver is loaded.'
                : 'Neither pdo_mysql nor pdo_cubrid is loaded.',
            recommendation: $recommendation,
            context: $loaded ? ['pdo_mysql' => $mysql, 'pdo_cubrid' => $cubrid] : [],
        );
    }

    /**
     * GD가 설치된 경우 JPEG, PNG, GIF 지원 여부를 확인한다.
     */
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

        $available = $missing === [];
        $recommendation = null;

        if (! $available) {
            $recommendation = 'Install GD with JPEG, PNG, and GIF support enabled.';
        }

        return new DoctorCheck(
            name: 'GD image functions',
            status: $available ? DoctorStatus::Ok : DoctorStatus::Error,
            detail: $available
                ? 'Required GD image functions are available.'
                : 'Some required GD image functions are missing.',
            recommendation: $recommendation,
            context: $available ? [] : ['missing' => $missing],
        );
    }

    /**
     * 필수 경로의 쓰기 권한과 환경별 설정 디렉터리의 생성 가능 여부를 확인한다.
     *
     * @return list<DoctorCheck>
     */
    private function checkWritablePaths(): array
    {
        $configDirectory = 'config/'.config('app.env', 'production');

        $paths = [
            'storage' => $this->application->storagePath(),
            'bootstrap/cache' => $this->application->bootstrapPath('cache'),
            $configDirectory => $this->application->basePath($configDirectory),
        ];

        $checks = [];

        foreach ($paths as $name => $path) {
            $isDirectory = $this->filesystem->isDirectory($path);
            $canCreateConfig = $name === $configDirectory
                && ! $isDirectory
                && $this->canCreateDirectory($path);

            $isWritable = $isDirectory && $this->filesystem->isWritable($path);
            $isUsable = $isWritable || $canCreateConfig;
            $recommendation = null;

            if (! $isUsable) {
                $recommendation = "Create {$path} and grant write permission to the web/CLI user.";
            }

            $detail = match (true) {
                $canCreateConfig => "{$path} can be created.",
                $isWritable => "{$path} is writable.",
                default => "{$path} is not writable or does not exist.",
            };

            $checks[] = new DoctorCheck(
                name: sprintf('Writable path: %s', $name),
                status: $isUsable ? DoctorStatus::Ok : DoctorStatus::Error,
                detail: $detail,
                recommendation: $recommendation,
            );
        }

        return $checks;
    }

    /**
     * 기존 파일이나 심볼릭 링크를 덮어쓰지 않고 상위 디렉터리에 새 경로를 만들 수 있는지 확인한다.
     */
    private function canCreateDirectory(string $path): bool
    {
        if ($this->filesystem->exists($path) || is_link($path)) {
            return false;
        }

        $parent = dirname($path);

        return $this->filesystem->isDirectory($parent) && $this->filesystem->isWritable($parent);
    }

    /**
     * Composer 자동 로더 파일이 프로젝트에 있는지 확인한다.
     */
    private function checkVendorAutoload(): DoctorCheck
    {
        $path = $this->application->basePath('vendor/autoload.php');

        $exists = $this->filesystem->isFile($path);
        $recommendation = null;

        if (! $exists) {
            $recommendation = 'Run composer install before installing or operating XE.';
        }

        return new DoctorCheck(
            name: 'Composer autoload',
            status: $exists ? DoctorStatus::Ok : DoctorStatus::Error,
            detail: $exists ? 'vendor/autoload.php exists.' : 'vendor/autoload.php is missing.',
            recommendation: $recommendation,
        );
    }

    /**
     * 키 값을 진단 결과에 노출하지 않고 설정 여부만 확인한다.
     */
    private function checkApplicationKey(): DoctorCheck
    {
        $configured = (string) config('app.key', '') !== '';
        $recommendation = null;

        if (! $configured) {
            $recommendation = 'Set APP_KEY before serving encrypted sessions or cookies.';
        }

        return new DoctorCheck(
            name: 'Application key',
            status: $configured ? DoctorStatus::Ok : DoctorStatus::Warning,
            detail: $configured ? 'APP_KEY is configured.' : 'APP_KEY is not configured.',
            recommendation: $recommendation,
        );
    }

    /**
     * XE 설치 기록의 유무와 읽기 상태를 점검한다.
     */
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

    /**
     * 작업 기록과 프로세스 상태를 비교해 관리자 확인이 필요한지 판단한다.
     */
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

        $hasOperation = $state['locked'] || $state['type'] !== null;

        $detail = match (true) {
            $state['recovered'] => 'Operation already recovered.',
            ! $hasOperation => 'No operation recorded.',
            default => sprintf(
                '%s: %s (process: %s).',
                $state['type'] ?? 'Operation',
                $state['status'],
                $state['process'],
            ),
        };

        $hasUnknownStatus = $hasOperation && $state['status'] === 'unknown';
        $lockedWithoutWorker = $state['locked'] && $state['process'] !== 'running';

        $hasFailureStatus = in_array(
            $state['status'],
            ['failed', 'expired', 'interrupted'],
            strict: true,
        );

        $needsAttention = ! $state['recovered']
            && ($hasUnknownStatus || $lockedWithoutWorker || $hasFailureStatus);

        $recommendation = null;

        if ($needsAttention) {
            $recoveryHint = $state['recoverable']
                ? 'After review: php artisan xe:operation:reset '.$state['id']
                : $state['recovery_reason'];

            $recommendation = "php artisan xe:operation:status\nphp artisan xe:operation:log\n".$recoveryHint;
        }

        return new DoctorCheck(
            name: 'Operation',
            status: $needsAttention ? DoctorStatus::Warning : DoctorStatus::Ok,
            detail: $detail,
            recommendation: $recommendation,
            context: $context,
        );
    }

    /**
     * 아직 생성되지 않은 작업 경로는 가장 가까운 상위 디렉터리에서 검사한다.
     */
    private function resolveDiskCheckDirectory(string $path): string
    {
        while (! is_dir($path)) {
            $parent = dirname($path);

            if ($parent === $path) {
                break;
            }

            $path = $parent;
        }

        return realpath($path) ?: $path;
    }

    /**
     * 지정한 경로의 디스크 여유 공간을 최소 요구량과 비교한다.
     */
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

        $sufficient = $freeBytes >= $minimumBytes;
        $recommendation = null;

        if (! $sufficient) {
            $recommendation = 'Free additional disk space before running install or update.';
        }

        return new DoctorCheck(
            name: 'Disk free space',
            status: $sufficient ? DoctorStatus::Ok : DoctorStatus::Error,
            detail: sprintf(
                $sufficient
                    ? 'Free disk space is %d MB at %s (minimum %d MB).'
                    : 'Free disk space is %d MB at %s, below the minimum %d MB.',
                (int) floor($freeBytes / 1_048_576),
                $path,
                (int) floor($minimumBytes / 1_048_576),
            ),
            recommendation: $recommendation,
            context: [
                'free_bytes' => $freeBytes,
                'path' => $path,
            ],
        );
    }

    /**
     * HTTPS HEAD 요청으로 외부 서비스의 연결과 응답 상태를 점검한다.
     */
    private function checkExternalEndpoint(string $checkName, string $endpointUrl): DoctorCheck
    {
        if (! extension_loaded('curl')) {
            return new DoctorCheck(
                name: $checkName,
                status: DoctorStatus::Skipped,
                detail: 'External connectivity check was skipped because the curl extension is missing.',
            );
        }

        try {
            $response = $this->httpClient->request('HEAD', $endpointUrl, [
                'timeout' => self::NETWORK_PROBE_TIMEOUT_SECONDS,
                'connect_timeout' => self::NETWORK_PROBE_TIMEOUT_SECONDS,
                'http_errors' => false,
                'allow_redirects' => ['protocols' => ['https']],
            ]);

            $httpStatusCode = $response->getStatusCode();
            $errorMessage = '';
        } catch (GuzzleException $exception) {
            $httpStatusCode = 0;
            $errorMessage = $exception->getMessage();
        }

        if ($httpStatusCode >= 200 && $httpStatusCode < 400) {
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

        $failureDetail = $errorMessage !== ''
            ? ': '.$errorMessage
            : sprintf(' with status %d', $httpStatusCode);

        return new DoctorCheck(
            name: $checkName,
            status: DoctorStatus::Error,
            detail: sprintf('HTTPS request to %s failed%s.', $endpointUrl, $failureDetail),
            recommendation: 'Check hosting firewall rules, outbound HTTPS access, DNS resolution, and repository availability.',
            context: [
                'url' => $endpointUrl,
                'status' => $httpStatusCode,
                'error' => $errorMessage,
            ],
        );
    }

    /**
     * 기본 데이터베이스 연결에서 PDO 인스턴스를 얻을 수 있는지 확인한다.
     */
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

    /**
     * 데이터베이스 드라이버에 따라 InnoDB 지원 여부를 점검한다.
     */
    private function checkDatabaseEngine(): DoctorCheck
    {
        $connection = (string) config('database.default', 'mysql');

        try {
            $database = $this->databaseManager->connection($connection);

            if (! in_array($database->getDriverName(), [
                'mysql',
                'mariadb',
            ], strict: true)) {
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

            $available = in_array(
                $support,
                ['YES', 'DEFAULT'],
                strict: true,
            );
            $recommendation = null;

            if (! $available) {
                $recommendation = 'Enable InnoDB in the database server before installing or updating XE.';
            }

            return new DoctorCheck(
                name: 'Database engine',
                status: $available ? DoctorStatus::Ok : DoctorStatus::Error,
                detail: sprintf(
                    $available
                        ? 'InnoDB support is available (%s).'
                        : 'InnoDB support is unavailable (%s).',
                    $support === '' ? 'UNKNOWN' : $support,
                ),
                recommendation: $recommendation,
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
