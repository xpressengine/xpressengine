<?php

/**
 * XeInstall.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use XePlugin;
use Xpressengine\Support\Migration;
use Xpressengine\User\UserHandler;

/**
 * Class XeInstall
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class XeInstall extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'xe:install {--config= : Prepared file for configure}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xpressengine installation';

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
            'url' => 'http://mysite.com',
            'timezone' => 'Asia/Seoul',
            'locale' => 'ko',
        ],
        'admin' => [
            'email' => null,
            'login_id' => 'admin',
            'password' => null,
            'display_name' => 'admin',
        ],
        'database' => [
            'driver' => 'mysql',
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
    private $noInteraction = false;

    /**
     * Execute the console command
     *
     * @return int
     * @throws Exception
     */
    public function handle()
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
        ini_set('opcache.enable', 0);

        $defaults = $this->defaultInfos;

        $this->noInteraction = ! $this->input->isInteractive()
            || ($this->input->hasOption('no-interaction') && $this->option('no-interaction'));

        $this->defaultInfos = $this->loadInstallConfig($this->option('config'));

        try {
            $this->process();

            $this->output->success('Install was completed successfully.');

            return self::SUCCESS;
        } catch (Exception $e) {
            $this->output->error('Install fail!! Try again.');

            $note = [
                'Check point for reinstall:',
                ' * remove [.env] file',
                ' * remove all table in your database',
            ];

            $this->output->note(implode(PHP_EOL, $note));

            throw $e;
        } finally {
            $this->defaultInfos = $defaults;
            $this->migrations = [];
            $this->appKey = null;
        }
    }

    public static function normalizeSiteUrl(string $url): ?string
    {
        $url = trim($url);

        if (! str_contains($url, '://')) {
            $url = 'http://'.(str_starts_with($url, '//') ? substr($url, 2) : $url);
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme']);

        if (
            ! in_array($scheme, [
                'http',
                'https',
            ], true)
            || isset($parts['user'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || ($parts['port'] ?? null) === 0
        ) {
            return null;
        }

        // Match the host and installation path used by Request::getHttpHost() and getBasePath().
        $host = strtolower($parts['host']);
        if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80)) {
            $host .= ':'.$parts['port'];
        }

        return $scheme.'://'.$host.rtrim($parts['path'] ?? '', '/');
    }

    /**
     * Prompt the user for input but hide the answer from the console.
     *
     * @param string $question question
     * @param bool $fallback fallback
     * @param string $default default answer
     * @return string
     */
    public function secretDefault($question, $fallback = true, $default = null)
    {
        if ($default !== null) {
            $question .= ' [imported from config file]';
        }

        $question = new Question($question);
        $question->setHidden(true)->setHiddenFallback($fallback);

        return $this->prompt($question) ?? $default;
    }

    /**
     * Prompt the user for input and validation the answer.
     *
     * @param string $question question
     * @param string $default default answer
     * @param callable|null $validator validator
     * @return string
     */
    public function askValidation($question, $default = null, ?callable $validator = null)
    {
        $question = new Question($question, $default);

        $question->setValidator($validator)->setMaxAttempts(null);

        return $this->prompt($question);
    }

    /**
     * Do process.
     *
     * @return void
     * @throws Exception
     */
    protected function process()
    {
        $this->info('[Check the system requirement]');
        $this->stepRequirement();

        // set db information
        $this->info('[Setup Database]');
        $this->stepDB();

        // set site information
        $this->info('[Setup Site]');
        $this->stepSiteInfo();

        // load framework, migrations, installPlugin, run composer post script
        $this->info('[Base Framework load]');
        $this->installFramework();

        // create admin and login
        $this->info('[Setup Admin information]');
        $this->stepAdmin();

        // make welcomepage
        $this->initializeCore();

        $this->disableDebugMode();

        // change directory permissions
        if (! windows_os()) {
            $this->info('[Setup Directory Permission]');
            $this->stepDirPermission();
        }

        $this->stepAgreeCollectEnv();

        $this->clearInstallationCache();
        $this->markInstalled();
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

        $result = [];

        foreach ($extensions as $ext) {
            $result[$ext] = extension_loaded($ext);
            $this->output->write("- check {$ext} extension: ");

            if ($result[$ext]) {
                $this->info('true');
            } else {
                $this->error('false');
            }
        }

        $this->output->newLine();

        if (in_array(false, $result, true)) {
            throw new RuntimeException('PHP extension is not ready! Please check php extensions. And retry install.');
        }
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
            $this->getDBInfo();

            try {
                $this->validateDBInfo($this->defaultInfos['database']);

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

        $this->setDBInfo($this->defaultInfos['database']);
    }

    /**
     * Set site information.
     *
     * @return void
     */
    protected function stepSiteInfo()
    {
        // get site info
        $this->getSiteInfo();

        // set site info
        $this->setSiteInfo($this->defaultInfos['site']);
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
            $this->getAdminInfo();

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
            $this->setStorageDirPermission();
        } catch (RuntimeException $e) {
            if ($e instanceof MissingInputException) {
                throw $e;
            }

            $this->error(
                'Fail to change storage directory permission. Check directory after install.'.PHP_EOL.' message: '.$e->getMessage(),
            );
        }

        try {
            $this->setBootCacheDirPermission();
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
     * @throws \Throwable
     */
    protected function installFramework()
    {
        $this->line('Base Framework is loading...');

        // reboot for load config
        $this->bootFramework();

        // migration
        // 각 패키지마다 필요한 database table을 생성하고, seeding
        // 필요한 directory와 file을 생성한다.
        $this->migrateCore();

        // plugin 설치를 위해 core service 를 load 하기 위한 reboot
        // booting framework with xpressengine service providers
        $this->bootFramework(true);

        // install and activate default plugins
        $this->installBasePlugins();

        // plugin 의 menu 생성 작업을 위한 reboot
        // booting framework with xpressengine service providers
        $this->bootFramework(true);

        $this->line("Base Framework is loaded\n");
    }

    /**
     * Create administrator account and login.
     *
     * @param array $config config for account
     * @return void
     * @throws Exception
     */
    protected function createAdminAndLogin($config)
    {
        $config['rating'] = 'super';
        $config['status'] = 'activated';
        $config['emailConfirmed'] = true;

        if (isset($config['login_id']) === false) {
            $config['login_id'] = 'admin';
        }

        // create admin account
        /** @var UserHandler $userHandler */
        $userHandler = app('xe.user');

        try {
            $admin = $userHandler->create($config);
        } catch (Exception $e) {
            $this->output->error($e->getMessage());

            throw $e;
        }

        // create mail config
        $info = [
            'from' => [
                'address' => $config['email'],
                'name' => $config['display_name'],
            ],
        ];

        $this->configFileGenerate('mail', $info);

        // create auth-admin config
        $info = [
            'admin' => [
                'session' => 'auth.admin',
                'expire' => 30,
                'password' => $config['password'],
            ],
        ];

        $this->configFileGenerate('auth', $info);

        // login admin
        /** @var Guard $auth */
        $auth = app('auth');
        $auth->login($admin);
    }

    /**
     * Use YAML as prompt defaults, or validate all settings before unattended installation.
     */
    private function loadInstallConfig($path): array
    {
        $info = $this->defaultInfos;

        if (
            $path === null
            && ! $this->noInteraction
            && ! $this->input->hasParameterOption('--config')
        ) {
            return $info;
        }

        $info = $this->readInstallSettings($path, $info);

        if (! $this->noInteraction) {
            return $info;
        }

        foreach ($info as $section => $settings) {
            foreach ($settings as $key => $value) {
                $info[$section][$key] = $this->validateSetting("{$section}.{$key}", $value);
            }
        }

        return $info;
    }

    private function readInstallSettings($path, array $info): array
    {
        if (! is_string($path) || ! is_file($path) || ! is_readable($path)) {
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
            if (! isset($info[$section]) || ! is_array($settings)) {
                throw new InvalidArgumentException('Expected database, site or admin settings in --config.');
            }

            foreach ($settings as $key => $value) {
                $validValue = $value === null || is_string($value) || is_int($value);

                if (! array_key_exists($key, $info[$section]) || ! $validValue) {
                    throw new InvalidArgumentException("Invalid setting in --config: {$section}.{$key}");
                }

                $info[$section][$key] = $value;
            }
        }

        return $info;
    }

    /**
     * Validate a setting from either the YAML file or an interactive answer.
     */
    private function validateSetting($key, $value)
    {
        if ($key === 'database.password') {
            return (string) $value;
        }

        if (trim((string) $value) === '') {
            throw new InvalidArgumentException("A value is required for {$key}.");
        }

        if ($key === 'site.url') {
            $value = self::normalizeSiteUrl($value);
        }

        $valid = match ($key) {
            'database.driver' => in_array($value, [
                'mysql',
                'cubrid',
            ], true),
            'database.port' => filter_var($value, FILTER_VALIDATE_INT, [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 65_535,
                ],
            ]) !== false,
            'database.charset' => in_array($value, [
                'utf8',
                'utf8mb4',
            ], true),
            'site.url' => $value !== null,
            'site.timezone' => in_array($value, timezone_identifiers_list(), true),
            'site.locale' => in_array($value, [
                'ko',
                'en',
            ], true),
            'admin.email' => app('validator')->make(['email' => $value], ['email' => 'required|email'])->passes(),
            default => true,
        };

        if (! $valid) {
            throw new InvalidArgumentException("Invalid value for {$key}.");
        }

        return $key === 'database.port' ? $value : (string) $value;
    }

    private function askSetting($key, $question)
    {
        $default = data_get($this->defaultInfos, $key);
        $answer = $this->askValidation($question, $default, fn ($value) => $this->validateSetting($key, $value));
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
    private function getDBInfo()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->line('Input Database Information.');

        $this->askSetting('database.driver', 'Driver');
        $this->askSetting('database.host', 'Host');
        $this->askSetting('database.port', 'Port');
        $this->askSetting('database.dbname', 'Database name');

        $charset = $this->defaultInfos['database']['charset'];

        $this->defaultInfos['database']['charset'] = $this->prompt(
            new ChoiceQuestion('Character set', [
                'utf8',
                'utf8mb4',
            ], $charset),
        );

        $this->askSetting('database.username', 'UserID');
        $password = $this->defaultInfos['database']['password'];
        $this->defaultInfos['database']['password'] = (string) $this->secretDefault('Password', false, $password);
    }

    /**
     * Validate database connect information.
     *
     * @param array $dbInfo connect information
     * @return bool
     * @throws Exception
     */
    private function validateDBInfo($dbInfo)
    {
        $this->info('[Checking Database Connection]');
        $this->line('Connecting Database using inputted database information..');

        try {
            if ($dbInfo['driver'] === 'cubrid') {
                $dsn = 'cubrid:host='.$dbInfo['host'].';dbname='.$dbInfo['dbname'];
            } else {
                $dsn = 'mysql:host='.$dbInfo['host'].';dbname='.$dbInfo['dbname'];
            }

            if ($dbInfo['port']) {
                $dsn .= ';port='.$dbInfo['port'];
            }

            $db = new PDO(
                $dsn,
                $dbInfo['username'],
                $dbInfo['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );

        } catch (Exception $e) {
            $this->output->error('Connection failed!! Check Your Database!'.$e->getMessage());

            throw $e;
        }

        $this->line('Connection successful.');
        $this->output->newLine();

        return true;
    }

    /**
     * Set database connect information.
     *
     * @param array $dbInfo connect information
     * @return void
     */
    private function setDBInfo($dbInfo)
    {
        $prefix = $dbInfo['prefix'];

        $info = [
            'default' => $dbInfo['driver'],
            'connections' => [
                'mysql' => [
                    'driver' => 'mysql',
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
                'cubrid' => [
                    'driver' => 'cubrid',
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

        $this->configFileGenerate('database', $info);
    }

    /**
     * Generate a config file.
     *
     * @param string $key key name
     * @param array $data data
     * @return void
     */
    private function configFileGenerate($key, array $data)
    {
        $dir = config_path().'/'.config('app.env', 'production');
        $this->makeDir($dir);

        $data = $this->encodeArr2Str($data);

        $file = $dir."/{$key}.php";
        $contents = '<?php'.str_repeat(PHP_EOL, 2).'return ['.PHP_EOL.$data.'];'.PHP_EOL;

        if (file_put_contents($file, $contents) !== strlen($contents)) {
            throw new RuntimeException("Unable to write configuration file: {$file}");
        }
    }

    /**
     * Make directory.
     *
     * @param string $dir directory path
     * @return bool
     */
    private function makeDir($dir)
    {
        /** @var Filesystem $filesystem */
        $filesystem = app('files');

        if (! $filesystem->isDirectory($dir)) {
            return $filesystem->makeDirectory($dir);
        }

        return true;
    }

    /**
     * Encode array to string.
     *
     * @param array $arr array
     * @param int $depth depth
     * @return string
     */
    private function encodeArr2Str(array $arr, $depth = 0)
    {
        $output = '';

        foreach ($arr as $key => $val) {
            if (is_array($val)) {
                $output .= $this->getIndent($depth)."'{$key}' => ".'['.PHP_EOL.$this->encodeArr2Str(
                    $val,
                    $depth + 1,
                ).$this->getIndent($depth).'],'.PHP_EOL;
            } else {
                $output .= $this->getIndent($depth)."'{$key}' => ".var_export($val, true).','.PHP_EOL;
            }
        }

        return $output;
    }

    /**
     * Get indent.
     *
     * @param int $depth depth
     * @return string
     */
    private function getIndent($depth)
    {
        $indent = '';

        for ($a = 0; $a <= $depth; $a++) {
            $indent .= str_repeat(' ', 4);
        }

        return $indent;
    }

    /**
     * Get site information.
     *
     * @return void
     */
    private function getSiteInfo()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->line('Input information for site.');

        $this->askSetting('site.url', 'site url');
        $this->askSetting('site.timezone', 'Timezone');
        $this->askSetting('site.locale', 'Locale (ko or en)');
    }

    /**
     * Set site information.
     *
     * @param array $siteInfo information
     * @param bool $debug set debug mode
     * @return void
     */
    private function setSiteInfo($siteInfo, $debug = true)
    {
        $info = [
            'debug' => $debug,
            'url' => $siteInfo['url'],
            'timezone' => $siteInfo['timezone'],
            'key' => $this->getKey(),
        ];

        $this->configFileGenerate('app', $info);

        $locales = [
            'ko',
            'en',
        ];

        if ($siteInfo['locale'] != 'ko') {
            $locales = [
                'en',
                'ko',
            ];
        }

        $info = [
            'lang' => [
                'locales' => $locales,
            ],
        ];

        $this->configFileGenerate('xe', $info);
    }

    /**
     * Get application key for encryption.
     *
     * @return string
     */
    private function getKey()
    {
        if (! $this->appKey) {
            $this->appKey = $this->getRandomKey($this->laravel['config']['app.cipher']);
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
    private function getRandomKey($cipher)
    {
        if ($cipher === 'AES-128-CBC') {
            return Str::random(16);
        }

        return Str::random(32);
    }

    /**
     * Get the path to the base of the install.
     *
     * @param string|null $path the path under the base path
     * @return string
     */
    private function getBasePath($path = null)
    {
        return base_path($path);
    }

    /**
     * Boot framework.
     *
     * @param bool $withXE enable XE
     * @return mixed
     * @throws Exception
     */
    private function bootFramework($withXE = false)
    {
        require $this->getBasePath('vendor/autoload.php');

        $appFile = $this->getBasePath('bootstrap/app.php');

        if (! file_exists($appFile)) {
            throw new Exception('Unable to find app loader: ~/bootstrap/app.php');
        }

        $app = include($appFile);

        $kernel = $app->make('Illuminate\Contracts\Console\Kernel');

        $kernel->bootstrap($withXE);

        return $app;
    }

    /**
     * Execute migrations for XE core.
     *
     * @return void
     */
    private function migrateCore()
    {
        /** @var Filesystem $filesystem */
        $filesystem = app('files');
        $files = $filesystem->files(base_path('migrations'));

        usort($files, function ($pre, $post) {
            return $pre->getFileName() <=> $post->getFileName();
        });

        $config = app('config');
        $config['database.default'] = $this->defaultInfos['database']['driver'];

        foreach ($files as $file) {
            $class = '\\Xpressengine\\Migrations\\'.basename($file, '.php');
            $this->migrations[] = $migration = new $class;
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
     * @throws \Throwable
     */
    private function installBasePlugins()
    {
        $plugins = $this->basePlugins;

        foreach ($plugins as $plugin) {
            XePlugin::activatePlugin($plugin);
        }
    }

    /**
     * Get administrator information.
     *
     * @return void
     */
    private function getAdminInfo()
    {
        if ($this->noInteraction) {
            $this->line('passed');

            return;
        }

        $this->line('Input information for site admin.');

        $this->askSetting('admin.email', 'Email');
        $this->askSetting('admin.login_id', 'ID');
        $this->askSetting('admin.display_name', 'Nickname');
        $this->defaultInfos['admin']['password'] = $this->getAdminPassword($this->defaultInfos['admin']);
    }

    /**
     * Get administrator password for authentication.
     *
     * @param array $adminInfo administrator information
     * @return string
     */
    private function getAdminPassword($adminInfo)
    {
        while (true) {
            $password = $this->secretDefault('Password', false, $adminInfo['password']);

            if (trim((string) $password) === '') {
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
        $this->setSiteInfo($this->defaultInfos['site'], false);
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
    private function setStorageDirPermission()
    {
        $storagePath = $this->getBasePath('storage');
        $storagePerm = '0707';

        if (! $this->noInteraction) {
            $this->line('Input directory permission for storage.');

            $storagePerm = $this->askValidation('./storage directory permission', $storagePerm);
        } else {
            $this->line('passed');
        }

        $process = new Process([
            'chmod',
            '-R',
            $storagePerm,
            $storagePath,
        ]);

        $process->run();

        // executes after the command finishes
        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput());
        }
    }

    /**
     * Set bootstrap cache directory permission.
     *
     * @return void
     */
    private function setBootCacheDirPermission()
    {
        $bootCachePath = $this->getBasePath('bootstrap/cache');
        $bootCachePerm = '0707';

        if (! $this->noInteraction) {
            $this->line('Input directory permission for bootstrap cache.');

            $bootCachePerm = $this->askValidation('./bootstrap/cache directory permission', $bootCachePerm);
        } else {
            $this->line('passed');
        }

        $process = new Process([
            'chmod',
            '-R',
            $bootCachePerm,
            $bootCachePath,
        ]);

        $process->run();

        // executes after the command finishes
        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput());
        }
    }

    private function clearInstallationCache(): void
    {
        // 설치 중에는 디버그 모드라 저장소가 캐시를 갱신하지 않는다.
        $db = app('db');
        $cache = app('cache.store');
        $keys = ['route@all' => true];

        foreach ([
            'config' => 'config',
            'permissions' => 'permission',
        ] as $table => $prefix) {
            foreach ($db->table($table)->get([
                'site_key',
                'name',
            ]) as $row) {
                $head = explode('.', $row->name, 2)[0];
                $keys["{$prefix}@{$row->site_key}:{$head}"] = true;
            }
        }

        foreach ($db->table('site')->pluck('site_key') as $siteKey) {
            $keys["route@{$siteKey}"] = true;
        }

        foreach ($db->table('instance_route')->get([
            'site_key',
            'url',
            'instance_id',
            'module',
        ]) as $route) {
            $keys["route@{$route->site_key}_{$route->url}"] = true;
            $keys["route@{$route->instance_id}"] = true;
            $keys["route@{$route->module}"] = true;
        }

        foreach ($keys as $key => $_) {
            if (! $cache->forget($key) && $cache->has($key)) {
                throw new RuntimeException('Unable to clear the installation cache.');
            }
        }
    }

    private function markInstalled(): void
    {
        app('files')->replace(app()->getInstalledPath(), __XE_VERSION__, 0644);
    }
}
