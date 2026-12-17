<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Doctor\Diagnostics;

use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Throwable;
use Xpressengine\Foundation\Application;

final readonly class Doctor
{
    private const MINIMUM_PHP_VERSION = '8.3.0';
    private const MINIMUM_FREE_DISK_SPACE_BYTES = 157286400;
    private const REQUIRED_EXTENSIONS = ['PDO', 'curl', 'fileinfo', 'gd', 'mbstring', 'openssl', 'zip'];

    public function __construct(
        private Application $application,
        private Filesystem $filesystem,
        private DatabaseManager $databaseManager,
    ) {
    }

    /** @param list<string> $additionalDiskPaths */
    public function inspect(
        bool $checkDatabase = true,
        bool $checkPluginRepository = false,
        bool $checkReleaseServer = false,
        bool $checkDiskSpace = false,
        bool $checkDatabaseEngine = false,
        array $additionalDiskPaths = [],
    ): DoctorReport {
        $phpSupported = version_compare(PHP_VERSION, self::MINIMUM_PHP_VERSION, '>=');
        $checks = [new DoctorCheck(
            'PHP version',
            $phpSupported ? DoctorStatus::Ok : DoctorStatus::Error,
            sprintf('PHP %s; XE minimum %s.', PHP_VERSION, self::MINIMUM_PHP_VERSION),
            $phpSupported ? null : 'Run XE with PHP '.self::MINIMUM_PHP_VERSION.' or newer.',
            ['version' => PHP_VERSION, 'minimum' => self::MINIMUM_PHP_VERSION],
        )];

        foreach (self::REQUIRED_EXTENSIONS as $extension) {
            $loaded = extension_loaded($extension);
            $checks[] = new DoctorCheck(
                'PHP extension: '.$extension,
                $loaded ? DoctorStatus::Ok : DoctorStatus::Error,
                $extension.($loaded ? ' extension is loaded.' : ' extension is missing.'),
                $loaded ? null : 'Install and enable the PHP '.$extension.' extension.',
            );
        }

        $pdoAvailable = extension_loaded('pdo_mysql') || extension_loaded('pdo_cubrid');
        $checks[] = new DoctorCheck(
            'PDO database driver',
            $pdoAvailable ? DoctorStatus::Ok : DoctorStatus::Error,
            $pdoAvailable ? 'At least one XE-supported PDO driver is loaded.' : 'Neither pdo_mysql nor pdo_cubrid is loaded.',
            $pdoAvailable ? null : 'Install pdo_mysql for MySQL/MariaDB or pdo_cubrid for CUBRID.',
            ['pdo_mysql' => extension_loaded('pdo_mysql'), 'pdo_cubrid' => extension_loaded('pdo_cubrid')],
        );
        $checks[] = $this->checkGdFunctions();

        $environment = (string) $this->application['config']->get('app.env', 'production');
        foreach ([
            'storage' => $this->application->storagePath(),
            'bootstrap/cache' => $this->application->bootstrapPath('cache'),
            'config/'.$environment => $this->application->basePath('config/'.$environment),
        ] as $name => $path) {
            $exists = $this->filesystem->isDirectory($path);
            $creatableConfig = str_starts_with($name, 'config/') && ! $exists
                && $this->filesystem->isDirectory(dirname($path))
                && $this->filesystem->isWritable(dirname($path));
            $writable = ($exists && $this->filesystem->isWritable($path)) || $creatableConfig;
            $checks[] = new DoctorCheck(
                'Writable path: '.$name,
                $writable ? DoctorStatus::Ok : DoctorStatus::Error,
                $path.($creatableConfig ? ' can be created.' : ($writable ? ' is writable.' : ' is not writable or does not exist.')),
                $writable ? null : 'Create '.$path.' and grant write permission to the web/CLI user.',
            );
        }

        $autoloadExists = $this->filesystem->isFile($this->application->basePath('vendor/autoload.php'));
        $checks[] = new DoctorCheck(
            'Composer autoload',
            $autoloadExists ? DoctorStatus::Ok : DoctorStatus::Error,
            $autoloadExists ? 'vendor/autoload.php exists.' : 'vendor/autoload.php is missing.',
            $autoloadExists ? null : 'Run composer install before installing or operating XE.',
        );
        $keyConfigured = (string) $this->application['config']->get('app.key', '') !== '';
        $checks[] = new DoctorCheck(
            'Application key',
            $keyConfigured ? DoctorStatus::Ok : DoctorStatus::Warning,
            $keyConfigured ? 'APP_KEY is configured.' : 'APP_KEY is not configured.',
            $keyConfigured ? null : 'Set APP_KEY before serving encrypted sessions or cookies.',
        );
        $checks[] = $this->checkInstalledMarker();

        if ($checkDiskSpace) {
            $directories = [];
            foreach ([$this->application->basePath(), ...$additionalDiskPaths] as $path) {
                // Workspaces may not exist yet; their nearest existing parent owns the volume.
                while (!is_dir($path) && dirname($path) !== $path) {
                    $path = dirname($path);
                }
                $path = realpath($path) ?: $path;
                if (!isset($directories[$path])) {
                    $checks[] = $this->checkDiskSpace($path);
                    $directories[$path] = true;
                }
            }
        }
        if ($checkPluginRepository) {
            $checks[] = $this->checkExternalEndpoint('Plugin repository connectivity', 'https://store.xehub.io');
        }
        if ($checkReleaseServer) {
            $checks[] = $this->checkExternalEndpoint('Release server connectivity', 'https://start.xpressengine.io/download/versions.txt');
        }

        $checks[] = $checkDatabase
            ? $this->checkDatabaseConnection()
            : new DoctorCheck('Database connection', DoctorStatus::Skipped, 'Database connection check was skipped by option.');
        if ($checkDatabaseEngine) {
            $checks[] = $checkDatabase
                ? $this->checkDatabaseEngine()
                : new DoctorCheck('Database engine', DoctorStatus::Skipped, 'Database engine check was skipped because the database connection check is disabled.');
        }

        return new DoctorReport($checks);
    }

    private function checkGdFunctions(): DoctorCheck
    {
        if (!extension_loaded('gd')) {
            return new DoctorCheck('GD image functions', DoctorStatus::Skipped, 'GD image format support was skipped because the gd extension is missing.');
        }
        $types = imagetypes();
        $missing = [];
        foreach (['jpeg' => IMG_JPG, 'png' => IMG_PNG, 'gif' => IMG_GIF] as $format => $flag) {
            if (($types & $flag) === 0) {
                $missing[] = $format;
            }
        }

        return new DoctorCheck(
            'GD image functions',
            $missing === [] ? DoctorStatus::Ok : DoctorStatus::Error,
            $missing === [] ? 'Required GD image functions are available.' : 'Some required GD image functions are missing.',
            $missing === [] ? null : 'Install GD with JPEG, PNG, and GIF support enabled.',
            ['missing' => $missing],
        );
    }

    private function checkInstalledMarker(): DoctorCheck
    {
        $path = $this->application->storagePath('app/installed');
        if (!$this->filesystem->exists($path)) {
            return new DoctorCheck('XE installed marker', DoctorStatus::Warning, 'XE is not marked as installed.', 'Run php artisan xe:install after requirements pass.', ['path' => $path]);
        }
        $version = trim($this->filesystem->get($path));

        return new DoctorCheck(
            'XE installed marker',
            $version === '' ? DoctorStatus::Warning : DoctorStatus::Ok,
            $version === '' ? 'XE installed marker exists but has no version.' : 'XE installed version is '.$version.'.',
            $version === '' ? 'Rewrite the installed marker through xe:install or xe:update.' : null,
            ['version' => $version, 'path' => $path],
        );
    }

    private function checkDiskSpace(string $path): DoctorCheck
    {
        $freeBytes = @disk_free_space($path);
        if (!is_numeric($freeBytes)) {
            return new DoctorCheck('Disk free space', DoctorStatus::Warning, 'Could not determine free disk space for '.$path.'.', 'Verify that the filesystem has enough free space for install/update work.', ['path' => $path]);
        }
        $sufficient = $freeBytes >= self::MINIMUM_FREE_DISK_SPACE_BYTES;

        return new DoctorCheck(
            'Disk free space',
            $sufficient ? DoctorStatus::Ok : DoctorStatus::Error,
            sprintf('Free disk space is %d MB at %s (minimum %d MB).', (int) floor($freeBytes / 1048576), $path, (int) floor(self::MINIMUM_FREE_DISK_SPACE_BYTES / 1048576)),
            $sufficient ? null : 'Free additional disk space before running install or update.',
            ['free_bytes' => $freeBytes, 'path' => $path],
        );
    }

    private function checkExternalEndpoint(string $checkName, string $endpointUrl): DoctorCheck
    {
        if (!extension_loaded('curl')) {
            return new DoctorCheck($checkName, DoctorStatus::Skipped, 'External connectivity check was skipped because the curl extension is missing.');
        }
        $handle = curl_init($endpointUrl);
        if ($handle === false) {
            return new DoctorCheck($checkName, DoctorStatus::Error, 'Failed to initialize curl.', 'Check the PHP curl extension and CLI runtime configuration.', ['url' => $endpointUrl]);
        }
        curl_setopt_array($handle, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        $response = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        $success = $response !== false && $status >= 200 && $status < 400;

        return new DoctorCheck(
            $checkName,
            $success ? DoctorStatus::Ok : DoctorStatus::Error,
            sprintf('HTTPS request to %s %s with status %d%s.', $endpointUrl, $success ? 'succeeded' : 'failed', $status, $error === '' ? '' : ': '.$error),
            $success ? null : 'Check outbound HTTPS access, DNS resolution, and repository availability.',
            ['url' => $endpointUrl, 'status' => $status, 'error' => $error],
        );
    }

    private function checkDatabaseConnection(): DoctorCheck
    {
        $connection = (string) $this->application['config']->get('database.default', 'mysql');
        try {
            $this->databaseManager->connection($connection)->getPdo();
        } catch (Throwable $exception) {
            return new DoctorCheck('Database connection', DoctorStatus::Error, sprintf('Database connection [%s] failed: %s', $connection, $exception->getMessage()), 'Check database credentials, network access, and the matching PDO driver.', ['connection' => $connection]);
        }

        return new DoctorCheck('Database connection', DoctorStatus::Ok, 'Database connection ['.$connection.'] is available.', context: ['connection' => $connection]);
    }

    private function checkDatabaseEngine(): DoctorCheck
    {
        $connection = (string) $this->application['config']->get('database.default', 'mysql');
        try {
            $database = $this->databaseManager->connection($connection);
            if (!in_array($database->getDriverName(), ['mysql', 'mariadb'], true)) {
                return new DoctorCheck('Database engine', DoctorStatus::Skipped, 'InnoDB is only required for MySQL/MariaDB.', context: ['connection' => $connection]);
            }
            $engines = $database->select('SHOW ENGINES');
        } catch (Throwable $exception) {
            return new DoctorCheck('Database engine', DoctorStatus::Error, 'Database engine check failed: '.$exception->getMessage(), 'Check permission to query engine metadata.', ['connection' => $connection]);
        }
        foreach ($engines as $engine) {
            if (strtoupper((string) ($engine->Engine ?? $engine->engine ?? '')) !== 'INNODB') {
                continue;
            }
            $support = strtoupper((string) ($engine->Support ?? $engine->support ?? ''));
            $available = in_array($support, ['YES', 'DEFAULT'], true);

            return new DoctorCheck('Database engine', $available ? DoctorStatus::Ok : DoctorStatus::Error, 'InnoDB support is '.($support ?: 'UNKNOWN').'.', $available ? null : 'Enable InnoDB before installing or updating XE.', ['connection' => $connection, 'support' => $support]);
        }

        return new DoctorCheck('Database engine', DoctorStatus::Error, 'InnoDB engine was not found in the database engine list.', 'Enable InnoDB before installing or updating XE.', ['connection' => $connection]);
    }
}
