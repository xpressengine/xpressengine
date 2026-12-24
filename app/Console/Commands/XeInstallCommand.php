<?php

/**
 * Class XeInstallCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use App\Console\Commands\Concerns\ValidatesConsoleInput;
use App\Facades\XePlugin;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;
use Xpressengine\Foundation\Application;
use Xpressengine\Support\Migration;
use Xpressengine\User\UserHandler;

/**
 * Class XeInstallCommand
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:install {--config= : Prepared file for configure}')]
#[Description('Xpressengine installation')]
final class XeInstallCommand extends Command
{
    use ValidatesConsoleInput;
    use UsesDoctorPreflight;

    private const DEFAULT_DIRECTORY_PERMISSION = '0707';

    private const AES_128_CBC_CIPHER = 'AES-128-CBC';

    private const AES_128_CBC_KEY_LENGTH = 16;

    private const DEFAULT_KEY_LENGTH = 32;

    private const DEFAULT_APP_ENV = 'production';

    private const CONFIG_DATABASE = 'database';

    private const CONFIG_APP = 'app';

    private const CONFIG_XE = 'xe';

    private const CONFIG_MAIL = 'mail';

    private const CONFIG_AUTH = 'auth';

    private const DATABASE_DRIVER_MYSQL = 'mysql';

    private const DATABASE_DRIVER_CUBRID = 'cubrid';

    private const DATABASE_DRIVERS = [self::DATABASE_DRIVER_MYSQL, self::DATABASE_DRIVER_CUBRID];

    private const DATABASE_CHARSETS = ['utf8', 'utf8mb4'];

    private const LOCALE_KO = 'ko';

    private const LOCALE_EN = 'en';

    private const ADMIN_RATING = 'super';

    private const ADMIN_STATUS = 'activated';

    private const ADMIN_SESSION = 'auth.admin';

    private const ADMIN_SESSION_EXPIRE_MINUTES = 30;

    private const PATH_VENDOR_AUTOLOAD = 'vendor/autoload.php';

    private const PATH_BOOTSTRAP_APP = 'bootstrap/app.php';

    private const PATH_MIGRATIONS = 'migrations';

    private const PATH_STORAGE = 'storage';

    private const PATH_BOOTSTRAP_CACHE = 'bootstrap/cache';

    private const OPTION_CONFIG = 'config';

    private const OPTION_NO_INTERACTION = 'no-interaction';

    /** @var Application */
    protected $laravel;

    /**
     * The plugins for activate after install.
     *
     * @var array
     */
    protected $basePlugins = [
        'board',
        'together',
        'claim',
        'ckeditor',
        'comment',
        'page',
        'news_client',
        'widget_page',
        'banner',
    ];

    /**
     * The list of class for migration.
     *
     * @var array
     */
    protected $migrations = [];

    /**
     * The key for the application.
     *
     * @var string
     */
    protected $appKey;

    /**
     * Default information.
     *
     * @var array
     */
    protected $defaultInfos = [
        'site' => [
            'url' => 'https://mysite.com',
            'timezone' => 'Asia/Seoul',
            'locale' => self::LOCALE_KO,
        ],
        'admin' => [
            'email' => null,
            'login_id' => 'admin',
            'password' => null,
            'display_name' => 'admin',
        ],
        'database' => [
            'driver' => self::DATABASE_DRIVER_MYSQL,
            'host' => 'localhost',
            'dbname' => null,
            'port' => '3306',
            'charset' => 'utf8',
            'username' => 'root',
            'password' => null,
            'prefix' => 'xe',
        ],
    ];

    /**
     * Indicates if interaction is disabled.
     *
     * @var bool
     */
    private bool $noInteraction = false;

    public function __construct(private readonly Filesystem $filesystem)
    {
        parent::__construct();
    }

    /**
     * Execute the console command
     *
     * @throws Exception
     */
    public function handle(): int
    {
        if (file_exists($this->laravel->getInstalledPath())) {
            $this->error('Already installed.');

            return self::FAILURE;
        }

        // cache 가 활성화 되어있는 경우, 한번 읽은 파일은 한번의 요청처리 과정중
        // 해당 파일을 변경하더라도 새로 읽지 않고 cache 된 파일내용을 이용하게 됨
        // 설치 과정중 config 파일들이 생성된 후 오류 발생시 config 파일들이 남게 되고,
        // 이 상태에서 재시도시 이전 파일이 읽혀지게되어 내용을 변경하였더라도 반영이 되지 않음
        // cache disable 로 인해 성능이슈가 발생한다면 생성되었던 파일을 지우는 방식으로 변경
        ini_set('opcache.enable', '0');

        $defaults = $this->defaultInfos;

        $this->noInteraction = ! $this->input->isInteractive()
            || ($this->input->hasOption(self::OPTION_NO_INTERACTION) && $this->option(self::OPTION_NO_INTERACTION));

        $this->defaultInfos = $this->loadInstallConfig($this->option(self::OPTION_CONFIG));

        try {
            $this->runInstallation();

            $this->components->info('Install was completed successfully.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->components->error('Install fail!! Try again.');

            $note = [
                'Check point for reinstall:',
                ' * remove [.env] file',
                ' * remove only leftover tables created by this failed installation',
            ];

            $this->output->note(implode(PHP_EOL, $note));

            throw $e;
        } finally {
            $this->defaultInfos = $defaults;
            $this->migrations = [];
            $this->appKey = null;
        }
    }

    /**
     * Do process.
     *
     * @return void
     * @throws Exception
     */
    protected function runInstallation()
    {
        $this->runInstallationSection(title: '[Check the system requirement]', callback: fn () => $this->stepRequirement());
        $this->runInstallationSection(title: '[Setup Database]', callback: fn () => $this->stepDB());
        $this->runInstallationSection(title: '[Setup Site]', callback: fn () => $this->stepSiteInfo());
        $this->runInstallationSection(title: '[Base Framework load]', callback: fn () => $this->installFramework());
        $this->runInstallationSection(title: '[Setup Admin information]', callback: fn () => $this->stepAdmin());
        $this->runInstallationSection(title: '[Initialize core]', callback: fn () => $this->initializeCore());
        $this->runInstallationSection(title: '[Disable debug mode]', callback: fn () => $this->disableDebugMode());

        if (! windows_os()) {
            $this->runInstallationSection(title: '[Setup Directory Permission]', callback: fn () => $this->stepDirPermission());
        }

        $this->stepAgreeCollectEnv();
        $this->runInstallationSection(title: '[Clear installation cache]', callback: fn () => $this->clearInstallationCaches());
        $this->runInstallationSection(title: '[Mark installation complete]', callback: fn () => $this->writeInstallationMarker());
    }

    /**
     * Check requirement.
     *
     * @return void
     * @throws Exception
     */
    protected function stepRequirement()
    {
        if (PHP_VERSION_ID < 80_300) {
            throw new RuntimeException('PHP 8.3 or later is required.');
        }

        $extensions = [
            'PDO',
            'pdo_mysql',
            'curl',
            'fileinfo',
            'gd',
            'mbstring',
            'openssl',
            'zip',
        ];

        $extensionAvailability = [];

        foreach ($extensions as $extension) {
            $extensionAvailability[$extension] = extension_loaded($extension);
            $this->output->write("- check {$extension} extension: ");

            if ($extensionAvailability[$extension]) {
                $this->info('true');
            } else {
                $this->error('false');
            }
        }

        $this->output->newLine();

        if (in_array(false, $extensionAvailability, true)) {
            throw new RuntimeException('PHP extension is not ready! Please check php extensions. And retry install.');
        }

        $this->runDoctorPreflight(
            checkDatabase: false,
            failureMessage: 'Installation preflight failed. Run xe:doctor --no-database --check-disk-space for details.',
            checkDiskSpace: true,
            additionalDiskPaths: [
                base_path(),
                storage_path('app'),
            ],
        );
    }

    /**
     * Set database connect information.
     *
     * @return void
     * @throws Exception
     */
    protected function stepDB()
    {
        while (true) {
            $this->collectDatabaseConfig();

            try {
                $this->validateDatabaseConnection($this->defaultInfos['database']);

                break;
            } catch (PDOException $e) {
                if ($this->noInteraction) {
                    throw $e;
                }

                $this->defaultInfos['database']['password'] = null;
            }
        }

        if (! $this->noInteraction) {
            $this->askSetting('database.prefix', 'Table Prefix');
        }

        $this->writeDatabaseConfig($this->defaultInfos['database']);
    }

    /**
     * Set site information.
     *
     * @return void
     */
    protected function stepSiteInfo()
    {
        // get site info
        $this->collectSiteConfig();

        // set site info
        $this->writeSiteConfigurationFiles($this->defaultInfos['site']);
    }

    /**
     * Set administrator information.
     *
     * @return void
     * @throws Exception
     */
    protected function stepAdmin()
    {
        while (true) {
            $this->collectAdminConfig();

            try {
                $this->createAdminAndLogin($this->defaultInfos['admin']);

                return;
            } catch (ValidationException $e) {
                if ($this->noInteraction) {
                    throw $e;
                }

                $this->defaultInfos['admin']['password'] = null;
            }
        }
    }

    /**
     * Set permission to directory.
     *
     * @return void
     */
    protected function stepDirPermission()
    {
        try {
            $this->applyStorageDirectoryPermission();
        } catch (RuntimeException $e) {
            if ($e instanceof MissingInputException) {
                throw $e;
            }

            $this->error(
                'Fail to change storage directory permission. Check directory after install.'.PHP_EOL.' message: '.$e->getMessage(),
            );
        }

        try {
            $this->applyBootstrapCacheDirectoryPermission();
        } catch (RuntimeException $e) {
            if ($e instanceof MissingInputException) {
                throw $e;
            }

            $this->error(
                'Fail to change bootstrap cache directory permission. Check directory after install.'.PHP_EOL.' message: '.$e->getMessage(),
            );
        }
    }

    /**
     * Confirm collecting to environment and set.
     *
     * @return void
     */
    protected function stepAgreeCollectEnv()
    {
        if ($this->noInteraction) {
            return;
        }

        $this->warn(
            PHP_EOL
            .'Try to collect environmental information for debugging from server of XE installed.'
            .PHP_EOL
            .'Your personal information will not be collected.',
        );

        $answer = $this->askValidation(
            'Do you agree to collect your system environmental information?',
            'yes',
            function ($value) {
                if (! in_array($value, [
                    'yes',
                    'no',
                ])) {
                    throw new Exception('Input only yes or no.');
                }

                return $value === 'yes';
            },
        );

        if ($answer === true) {
            app('xe.plugin.news_client')->getHandler()->setAgree(true);
        }
    }

    /**
     * Install framework
     *
     * @return void
     * @throws Exception
     * @throws Throwable
     */
    protected function installFramework()
    {
        $this->line('Base Framework is loading...');

        // reboot for load config
        $this->bootstrapFramework();

        // migration
        // 각 패키지마다 필요한 database table을 생성하고, seeding
        // 필요한 directory와 file을 생성한다.
        $this->runCoreMigrations();

        // plugin 설치를 위해 core service 를 load 하기 위한 reboot
        // booting framework with xpressengine service providers
        $this->bootstrapFramework(true);

        // install and activate default plugins
        $this->activateBasePlugins();

        // plugin 의 menu 생성 작업을 위한 reboot
        // booting framework with xpressengine service providers
        $this->bootstrapFramework(true);

        $this->line("Base Framework is loaded\n");
    }

    /**
     * Create administrator account and login.
     *
     * @param array $config config for account
     * @return void
     * @throws Exception
     */
    protected function createAdminAndLogin(#[SensitiveParameter] $config)
    {
        $config = $this->normalizeAdministratorConfig($config);
        $admin = $this->createAdministratorAccount($config);
        $this->writeAdministratorMailConfig($config);
        $this->writeAdministratorAuthConfig($config);
        $this->loginAsAdministrator($admin);
    }

    /**
     * Prompt the user for input but hide the answer from the console.
     *
     * @param string $question question
     * @param bool $fallback fallback
     * @param string $default default answer
     * @return string
     */
    private function secretDefault(
        $question,
        $fallback = true,
        #[SensitiveParameter] $default = null
    ) {
        if (filled($default) && $this->prompt(new ConfirmationQuestion(
            "Keep current {$question}?",
            true
        ))) {
            return $default;
        }

        $question = new Question($question);
        $question->setHidden(true)->setHiddenFallback($fallback);

        return $this->prompt($question);
    }

    /**
     * Prompt the user for input and validation the answer.
     *
     * @param string $question question
     * @param string $default default answer
     * @param callable|null $validator validator
     * @return string
     */
    private function askValidation($question, $default = null, ?callable $validator = null)
    {
        $question = new Question($question, $default);

        $question->setValidator($validator)->setMaxAttempts(null);

        return $this->prompt($question);
    }

    private function normalizeAdministratorConfig(#[SensitiveParameter] array $adminConfig): array
    {
        $adminConfig['rating'] = self::ADMIN_RATING;
        $adminConfig['status'] = self::ADMIN_STATUS;
        $adminConfig['emailConfirmed'] = true;
        $adminConfig['login_id'] ??= 'admin';

        return $adminConfig;
    }

    private function validateAdminEmail(mixed $email): string
    {
        $email = trim((string) $email);
        $validator = app('validator')->make(['email' => $email], [
            'email' => [
                'required',
                'email',
            ],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Invalid Email address.');
        }

        return $email;
    }

    private function createAdministratorAccount(#[SensitiveParameter] array $adminConfig): Authenticatable
    {
        try {
            return app(UserHandler::class)->create($adminConfig);
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            throw $e;
        }
    }

    private function writeAdministratorMailConfig(#[SensitiveParameter] array $adminConfig): void
    {
        $mailConfig = [
            'from' => [
                'address' => $adminConfig['email'],
                'name' => $adminConfig['display_name'],
            ],
        ];

        $this->writeConfigFile(self::CONFIG_MAIL, $mailConfig);
    }

    private function writeAdministratorAuthConfig(#[SensitiveParameter] array $adminConfig): void
    {
        $authConfig = [
            'admin' => [
                'session' => self::ADMIN_SESSION,
                'expire' => self::ADMIN_SESSION_EXPIRE_MINUTES,
                'password' => $adminConfig['password'],
            ],
        ];

        $this->writeConfigFile(self::CONFIG_AUTH, $authConfig);
    }

    private function loginAsAdministrator(Authenticatable $authenticatable): void
    {
        $auth = app('auth');
        $auth->login($authenticatable);
    }

    /**
     * Use YAML as prompt defaults, or validate all settings before unattended installation.
     */
    private function loadInstallConfig($path): array
    {
        $installationSettings = $this->defaultInfos;

        if (
            $path === null
            && ! $this->noInteraction
            && ! $this->input->hasParameterOption('--config')
        ) {
            return $installationSettings;
        }

        $installationSettings = $this->readInstallSettings($path, $installationSettings);

        if (! $this->noInteraction) {
            return $installationSettings;
        }

        foreach ($installationSettings as $section => $settings) {
            foreach ($settings as $key => $value) {
                $installationSettings[$section][$key] = $this->validateSetting(
                    "{$section}.{$key}",
                    $value
                );
            }
        }

        return $installationSettings;
    }

    private function readInstallSettings(
        $path,
        #[SensitiveParameter] array $installationSettings
    ): array {
        if (
            ! is_string($path)
            || ! is_file($path)
            || ! is_readable($path)
        ) {
            throw new InvalidArgumentException('Provide a readable installation file with --config.');
        }

        try {
            $config = Yaml::parseFile($path);
        } catch (ParseException $e) {
            // A YAML error may contain the source line, including a password.
            throw new InvalidArgumentException('Invalid installation YAML at line '.$e->getParsedLine().'.');
        }

        if (! is_array($config) || ! $config) {
            throw new InvalidArgumentException('Expected installation settings in --config.');
        }

        foreach ($config as $section => $settings) {
            if (! isset($installationSettings[$section]) || ! is_array($settings)) {
                throw new InvalidArgumentException('Expected database, site or admin settings in --config.');
            }

            foreach ($settings as $key => $value) {
                $validValue = $value === null || is_string($value) || is_int($value);

                if (! array_key_exists($key, $installationSettings[$section]) || ! $validValue) {
                    throw new InvalidArgumentException("Invalid setting in --config: {$section}.{$key}");
                }

                $installationSettings[$section][$key] = $value;
            }
        }

        if (! isset($config['database']['port'])) {
            $installationSettings['database']['port'] = $this->defaultDatabasePort($installationSettings['database']['driver']);
        }

        return $installationSettings;
    }

    /**
     * Validate a setting from either the YAML file or an interactive answer.
     */
    private function validateSetting(
        $key,
        #[SensitiveParameter] $value
    ) {
        if ($key === 'database.password') {
            return (string) $value;
        }

        if ($key !== 'database.port' && blank((string) $value)) {
            throw new InvalidArgumentException("A value is required for {$key}.");
        }

        try {
            $value = match ($key) {
                'site.url' => $this->validateUrlInput($value),
                'admin.email' => $this->validateAdminEmail($value),
                'admin.password' => (string) $value,
                'directory.permission' => $this->validateDirectoryPermission($value),
                'database.port' => $this->validateDatabasePort($value),
                'site.timezone' => $this->validateTimezone($value),
                'site.locale' => $this->validateLocale($value, [self::LOCALE_KO, self::LOCALE_EN]),
                default => $this->validateRequiredInput($value, $key),
            };
        } catch (RuntimeException $e) {
            throw new InvalidArgumentException("Invalid value for {$key}.", previous: $e);
        }

        $valid = match ($key) {
            'database.driver' => in_array($value, self::DATABASE_DRIVERS, true),
            'database.charset' => preg_match('/\A[A-Za-z0-9_]{1,64}\z/D', $value) === 1,
            default => true,
        };

        if (! $valid) {
            throw new InvalidArgumentException("Invalid value for {$key}.");
        }

        return $value;
    }

    private function askSetting($key, $question)
    {
        $default = data_get($this->defaultInfos, $key);
        $answer = $this->askValidation($question, $default, fn ($value) => $this->validateSetting(
            $key,
            $value
        ));
        data_set($this->defaultInfos, $key, $answer);
    }

    private function prompt(Question $question)
    {
        $answer = $this->output->askQuestion($question);

        // Symfony can return a default on EOF and silently disable further questions.
        if (! $this->input->isInteractive()) {
            throw new MissingInputException('Installation cancelled.');
        }

        return $answer;
    }

    /**
     * Get database connect information.
     *
     * @return void
     */
    private function collectDatabaseConfig()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->promptDatabaseConnection();
        $this->promptDatabaseCredentials();
        $this->displayDatabaseConfigSummary($this->defaultInfos['database']);
    }

    private function defaultDatabasePort(?string $driver): string
    {
        return match ($driver) {
            self::DATABASE_DRIVER_CUBRID => '33000',
            default => '3306',
        };
    }

    private function promptDatabaseConnection(): void
    {
        $this->components->twoColumnDetail('Database', 'Configuration');
        $currentDriver = $this->defaultInfos['database']['driver'];
        $driver = $this->prompt(new ChoiceQuestion(
            'Database driver',
            self::DATABASE_DRIVERS,
            $this->resolveChoiceDefault(
                $currentDriver,
                self::DATABASE_DRIVERS,
                self::DATABASE_DRIVER_MYSQL
            ),
        ));

        if ($driver !== $currentDriver) {
            $this->defaultInfos['database']['driver'] = $driver;
            $this->defaultInfos['database']['port'] = $this->defaultDatabasePort($driver);
        }
        $this->askSetting('database.host', 'Host');
        $this->askSetting('database.port', 'Port');
        $this->askSetting('database.dbname', 'Database name');

        $selectedCharset = $this->prompt(new ChoiceQuestion(
            'Character set',
            [...self::DATABASE_CHARSETS, 'custom'],
            $this->resolveChoiceDefault(
                $this->defaultInfos['database']['charset'],
                self::DATABASE_CHARSETS,
                'custom'
            ),
        ));

        if ($selectedCharset === 'custom') {
            $this->askSetting('database.charset', 'Character set');
        } else {
            $this->defaultInfos['database']['charset'] = $selectedCharset;
        }
    }

    private function promptDatabaseCredentials(): void
    {
        $this->components->twoColumnDetail('Database', 'Credentials');
        $this->askSetting('database.username', 'UserID');
        $this->defaultInfos['database']['password'] = $this->askDatabasePassword(
            $this->defaultInfos['database']['password'],
        );
    }

    private function askDatabasePassword(#[SensitiveParameter] ?string $currentPassword): string
    {
        return (string) $this->secretDefault('database password', false, $currentPassword);
    }

    private function resolveChoiceDefault(mixed $configuredValue, array $choices, string $fallback): string
    {
        if (is_string($configuredValue) && in_array($configuredValue, $choices, strict: true)) {
            return $configuredValue;
        }

        return $fallback;
    }

    private function displayDatabaseConfigSummary(#[SensitiveParameter] array $dbInfo): void
    {
        $this->table([
            'Database',
            'Value',
        ], [
            [
                'Driver',
                $dbInfo['driver'],
            ],
            [
                'Host',
                $dbInfo['host'],
            ],
            [
                'Port',
                $dbInfo['port'] === '' ? '(none)' : $dbInfo['port'],
            ],
            [
                'Name',
                $dbInfo['dbname'],
            ],
            [
                'Charset',
                $dbInfo['charset'],
            ],
            [
                'Username',
                $dbInfo['username'],
            ],
            [
                'Password',
                $dbInfo['password'] === null || $dbInfo['password'] === '' ? 'empty' : 'configured',
            ],
        ]);
    }

    /**
     * Validate database connect information.
     *
     * @param array $dbInfo connect information
     * @throws Exception
     */
    private function validateDatabaseConnection(#[SensitiveParameter] array $dbInfo): void
    {
        $this->components->task(
            'Validate database connection',
            function () use ($dbInfo): bool {
                try {
                    new PDO(
                        dsn: $this->buildDatabaseDsn($dbInfo),
                        username: $dbInfo['username'],
                        password: $dbInfo['password'] ?? null,
                        options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
                    );
                } catch (Exception $e) {
                    $this->components->error('Connection failed. Check your database: '.$e->getMessage());
    
                    throw $e;
                }
    
                return true;
            }
        );
    }

    /**
     * Set database connect information.
     *
     * @param array $dbInfo connect information
     */
    private function writeDatabaseConfig(#[SensitiveParameter] array $dbInfo): void
    {
        $prefix = $dbInfo['prefix'];

        $databaseConfig = [
            'default' => $dbInfo['driver'],
            'connections' => [
                self::DATABASE_DRIVER_MYSQL => [
                    'driver' => self::DATABASE_DRIVER_MYSQL,
                    'host' => $dbInfo['host'],
                    'database' => $dbInfo['dbname'],
                    'username' => $dbInfo['username'],
                    'password' => $dbInfo['password'],
                    'port' => $dbInfo['port'],
                    'charset' => $dbInfo['charset'],
                    'collation' => $dbInfo['charset'].'_unicode_ci',
                    'prefix' => $prefix.'_',
                    'strict' => false,
                ],
                self::DATABASE_DRIVER_CUBRID => [
                    'driver' => self::DATABASE_DRIVER_CUBRID,
                    'host' => $dbInfo['host'],
                    'database' => $dbInfo['dbname'],
                    'username' => $dbInfo['username'],
                    'password' => $dbInfo['password'],
                    'port' => $dbInfo['port'],
                    'charset' => 'utf8',
                    'prefix' => $prefix.'_',
                ],
            ],
        ];

        $this->writeConfigFile(self::CONFIG_DATABASE, $databaseConfig);
    }

    /**
     * Generate a config file.
     *
     * @param string $key key name
     * @param array $data data
     */
    private function writeConfigFile(
        string $key,
        #[SensitiveParameter] array $configData
    ): void {
        $configDirectory = $this->resolveConfigDirectory();
        $configFilePath = "{$configDirectory}/{$key}.php";
        $this->ensureDirectoryExists($configDirectory);
        $this->writeFileOrFail($configFilePath, $this->buildConfigFileContents($configData));
        $this->invalidateCachedConfigFile($configFilePath);
    }

    /**
     * Make directory.
     *
     * @param string $dir directory path
     * @return bool
     */
    private function ensureDirectoryExists(string $directory): void
    {
        if (! $this->filesystem->isDirectory($directory) && ! $this->filesystem->makeDirectory(
            $directory,
            0755,
            true
        )) {
            throw new RuntimeException("Failed to create directory [{$directory}].");
        }
    }

    /**
     * Encode array to string.
     *
     * @param array $arr array
     */
    private function encodeConfigArray(
        #[SensitiveParameter] array $configItems,
        int $depth = 0
    ): string {
        $encodedConfig = '';

        foreach ($configItems as $key => $value) {
            $encodedConfig .= $this->formatConfigArrayItem(key: $key, value: $value, depth: $depth);
        }

        return $encodedConfig;
    }

    private function formatConfigArrayItem(
        string|int $key,
        #[SensitiveParameter] mixed $value,
        int $depth
    ): string {
        $indent = str_repeat(' ', ($depth + 1) * 4);
        $formattedKey = var_export($key, true);

        if (is_array($value)) {
            $nestedItems = $this->encodeConfigArray($value, depth: $depth + 1);

            return $indent.$formattedKey.' => ['.PHP_EOL.$nestedItems.$indent.'],'.PHP_EOL;
        }

        $formattedValue = $this->formatConfigScalarValue($value);

        return $indent.$formattedKey.' => '.$formattedValue.','.PHP_EOL;
    }

    private function formatConfigScalarValue(#[SensitiveParameter] mixed $value): string
    {
        return var_export($value, true);
    }

    /**
     * Get indent.
     *
     * @param int $depth depth
     * @return string
     */

    /**
     * Get site information.
     *
     * @return void
     */
    private function collectSiteConfig()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->promptSiteConfig();
    }

    private function promptSiteConfig(): void
    {
        $this->components->twoColumnDetail('Site', 'Configuration');
        $this->askSetting('site.url', 'site url');
        $this->askSetting('site.timezone', 'Timezone');
        $this->askSetting('site.locale', 'Locale (ko or en)');
    }

    /**
     * Set site information.
     *
     * @param array $siteInfo information
     * @param bool $debug set debug mode
     */
    private function writeSiteConfigurationFiles(array $siteInfo, bool $debug = true): void
    {
        $this->writeConfigFile(self::CONFIG_APP, $this->buildApplicationConfig($siteInfo, $debug));
        $this->writeConfigFile(self::CONFIG_XE, $this->buildLocaleConfig($siteInfo));
    }

    private function buildApplicationConfig(array $siteInfo, bool $debug): array
    {
        return [
            'debug' => $debug,
            'url' => $siteInfo['url'],
            'timezone' => $siteInfo['timezone'],
            'key' => $this->applicationEncryptionKey(),
        ];
    }

    private function buildLocaleConfig(array $siteInfo): array
    {
        $siteLocales = $this->orderedSiteLocales($siteInfo['locale']);

        return ['lang' => ['locales' => $siteLocales]];
    }

    private function orderedSiteLocales(string $defaultLocale): array
    {
        if ($defaultLocale !== self::LOCALE_KO) {
            return [self::LOCALE_EN, self::LOCALE_KO];
        }

        return [self::LOCALE_KO, self::LOCALE_EN];
    }

    /**
     * Get application key for encryption.
     *
     * @return string
     */
    private function applicationEncryptionKey()
    {
        if (! $this->appKey) {
            $this->appKey = $this->generateApplicationEncryptionKey($this->laravel->make('config')->get('app.cipher'));
        }

        return $this->appKey;
    }

    /**
     * Generate a random key for the application.
     *
     * Illuminate\Foundation\Console\KeyGenerateCommand
     *
     * @param string $cipher cipher
     * @return string
     */
    private function generateApplicationEncryptionKey($cipher)
    {
        if ($cipher === self::AES_128_CBC_CIPHER) {
            return Str::random(self::AES_128_CBC_KEY_LENGTH);
        }

        return Str::random(self::DEFAULT_KEY_LENGTH);
    }

    /**
     * Boot framework.
     *
     * @param bool $withXE enable XE
     * @throws RuntimeException
     */
    private function bootstrapFramework(bool $withXE = false): void
    {
        require base_path(self::PATH_VENDOR_AUTOLOAD);

        $appFile = base_path(self::PATH_BOOTSTRAP_APP);

        if (! file_exists($appFile)) {
            throw new RuntimeException('Unable to find app loader: ~/bootstrap/app.php');
        }

        $app = include($appFile);

        $consoleKernel = $app->make(ConsoleKernelContract::class);

        $consoleKernel->bootstrap(withXE: $withXE);
    }

    /**
     * Execute migrations for XE core.
     *
     * @return void
     */
    private function runCoreMigrations()
    {
        $files = $this->filesystem->files(base_path(self::PATH_MIGRATIONS));

        usort($files, fn ($pre, $post): int => $pre->getFilename() <=> $post->getFilename());

        config([self::CONFIG_DATABASE.'.default' => $this->defaultInfos['database']['driver']]);

        foreach ($files as $file) {
            $class = '\\Xpressengine\\Migrations\\'.$file->getBasename('.php');
            $this->migrations[] = $migration = new $class();
            /** @var Migration $migration */
            $migration->install();
        }

        foreach ($this->migrations as $migration) {
            if (method_exists($migration, 'installed')) {
                $migration->installed();
            }
        }
    }

    /**
     * Install base plugins.
     *
     * @return void
     *
     * @throws Throwable
     */
    private function activateBasePlugins()
    {
        foreach ($this->basePlugins as $plugin) {
            try {
                XePlugin::activatePlugin($plugin);
            } catch (Throwable $e) {
                throw new RuntimeException(
                    "Failed to activate base plugin [{$plugin}].",
                    (int) $e->getCode(),
                    $e,
                );
            }
        }
    }

    /**
     * Get administrator information.
     *
     * @return void
     */
    private function collectAdminConfig()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->promptAdminAccount();
    }

    private function promptAdminAccount(): void
    {
        $this->components->twoColumnDetail('Admin', 'Account');
        $this->askSetting('admin.email', 'Email');
        $this->askSetting('admin.login_id', 'ID');
        $this->askSetting('admin.display_name', 'Nickname');
        $this->defaultInfos['admin']['password'] = $this->askAdminPassword($this->defaultInfos['admin']);
    }

    /**
     * Get administrator password for authentication.
     *
     * @param array $adminInfo administrator information
     * @return string
     */
    private function askAdminPassword(#[SensitiveParameter] $adminInfo)
    {
        while (true) {
            $password = $this->secretDefault('admin password', false, $adminInfo['password']);

            if (blank((string) $password)) {
                $this->output->error('Input a password.');

                continue;
            }

            if (
                $password === $adminInfo['password']
                || $password === $this->secretDefault('Password again', false)
            ) {
                return (string) $password;
            }

            $this->output->error('Password not matched');
        }
    }

    /**
     * Disable debug mode.
     *
     * @return void
     */
    private function disableDebugMode()
    {
        $this->writeSiteConfigurationFiles($this->defaultInfos['site'], false);
    }

    /**
     * Initialize XE core.
     *
     * @return void
     */
    private function initializeCore()
    {
        foreach ($this->migrations as $migration) {
            if (method_exists($migration, 'init')) {
                $migration->init();
            }
        }

        foreach ($this->migrations as $migration) {
            if (method_exists($migration, 'initialized')) {
                $migration->initialized();
            }
        }
    }

    /**
     * Set storage directory permission.
     *
     * @return void
     */
    private function applyStorageDirectoryPermission()
    {
        $storagePath = base_path(self::PATH_STORAGE);
        $storagePermission = $this->resolveDirectoryPermission(
            targetName: 'Storage',
            label: './storage directory permission',
        );

        $this->runChmod($storagePath, $storagePermission);
    }

    /**
     * Set bootstrap cache directory permission.
     *
     * @return void
     */
    private function applyBootstrapCacheDirectoryPermission()
    {
        $bootstrapCachePath = base_path(self::PATH_BOOTSTRAP_CACHE);
        $bootstrapCachePermission = $this->resolveDirectoryPermission(
            targetName: 'Bootstrap cache',
            label: './bootstrap/cache directory permission',
        );

        $this->runChmod($bootstrapCachePath, $bootstrapCachePermission);
    }

    private function resolveDirectoryPermission(string $targetName, string $label): string
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return self::DEFAULT_DIRECTORY_PERMISSION;
        }

        return $this->promptDirectoryPermission(
            targetName: $targetName,
            label: $label,
            defaultPermission: self::DEFAULT_DIRECTORY_PERMISSION,
        );
    }

    private function promptDirectoryPermission(string $targetName, string $label, string $defaultPermission): string
    {
        $this->line('Input directory permission for '.$targetName.'.');

        return $this->askValidation(
            $label,
            $defaultPermission,
            fn ($permission) => $this->validateSetting('directory.permission', $permission),
        );
    }

    private function runChmod(string $targetPath, string $permission): void
    {
        $process = new Process([
            'chmod',
            '-R',
            $permission,
            $targetPath,
        ]);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput());
        }
    }

    private function clearInstallationCaches(): void
    {
        // Installation runs before these repositories start refreshing their caches.
        $databaseHandler = app('db');
        $cacheRepository = app('cache.store');
        $this->clearInstalledConfigCache($databaseHandler, $cacheRepository);
        $this->clearInstalledPermissionCache($databaseHandler, $cacheRepository);
        $this->clearInstalledRouteCache($databaseHandler, $cacheRepository);
    }

    private function clearInstalledConfigCache($databaseHandler, $cacheRepository): void
    {
        $keys = [];

        foreach ($databaseHandler->table('config')->get([
            'site_key',
            'name',
        ]) as $config) {
            $head = explode('.', (string) $config->name, 2)[0];
            $keys["config@{$config->site_key}:{$head}"] = true;
        }

        foreach ($keys as $key => $_) {
            $this->forgetInstallationCache($cacheRepository, $key);
        }
    }

    private function clearInstalledPermissionCache($databaseHandler, $cacheRepository): void
    {
        $keys = [];

        foreach ($databaseHandler->table('permissions')->get([
            'site_key',
            'name',
        ]) as $permission) {
            $head = explode('.', (string) $permission->name, 2)[0];
            $keys["permission@{$permission->site_key}:{$head}"] = true;
        }

        foreach ($keys as $key => $_) {
            $this->forgetInstallationCache($cacheRepository, $key);
        }
    }

    private function clearInstalledRouteCache($databaseHandler, $cacheRepository): void
    {
        $keys = ['route@all' => true];

        foreach ($databaseHandler->table('site')->pluck('site_key') as $siteKey) {
            $keys["route@{$siteKey}"] = true;
        }

        foreach ($databaseHandler->table('instance_route')->get([
            'site_key', 'url', 'instance_id', 'module',
        ]) as $route) {
            $keys["route@{$route->site_key}_{$route->url}"] = true;
            $keys["route@{$route->instance_id}"] = true;
            $keys["route@{$route->module}"] = true;
        }

        foreach ($keys as $key => $_) {
            $this->forgetInstallationCache($cacheRepository, $key);
        }
    }

    private function forgetInstallationCache($cacheRepository, string $key): void
    {
        if (! $cacheRepository->forget($key) && $cacheRepository->has($key)) {
            throw new RuntimeException('Unable to clear the installation cache.');
        }
    }

    private function writeInstallationMarker(): void
    {
        $this->filesystem->replace($this->laravel->getInstalledPath(), __XE_VERSION__, 0644);
    }

    private function buildDatabaseDsn(#[SensitiveParameter] array $dbInfo): string
    {
        $dsn = $dbInfo['driver'] === self::DATABASE_DRIVER_CUBRID
            ? 'cubrid:host='.$dbInfo['host'].';dbname='.$dbInfo['dbname']
            : 'mysql:host='.$dbInfo['host'].';dbname='.$dbInfo['dbname'];

        $port = (string) ($dbInfo['port'] ?? '');

        if (filled($port)) {
            $dsn .= ';port='.$port;
        }

        return $dsn;
    }

    private function resolveConfigDirectory(): string
    {
        return config_path().'/'.config('app.env', self::DEFAULT_APP_ENV);
    }

    private function buildConfigFileContents(#[SensitiveParameter] array $configData): string
    {
        $encodedConfig = $this->encodeConfigArray($configData);
        $lines = [
            '<?php',
            '',
            'return [',
            $encodedConfig,
            '];',
        ];

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function writeFileOrFail(
        string $configFilePath,
        #[SensitiveParameter] string $contents
    ): void {
        if (file_put_contents($configFilePath, $contents) !== strlen($contents)) {
            throw new RuntimeException("Failed to write config file [{$configFilePath}].");
        }
    }

    private function invalidateCachedConfigFile(string $configFilePath): void
    {
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($configFilePath, true);
        }
    }

    private function runInstallationSection(string $title, callable $callback): void
    {
        $this->components->info(
            $title,
        );

        $callback();
    }
}
