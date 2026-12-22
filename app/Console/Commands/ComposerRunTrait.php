<?php
/**
 * ComposerRunTrait.php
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

use Carbon\Carbon;
use Composer\Console\Application;
use Composer\Util\Platform;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;
use Xpressengine\Plugin\Composer\Composer;

/**
 * Trait ComposerRunTrait
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
trait ComposerRunTrait
{
    /**
     * prepareComposer
     *
     * @return void
     * @throws \Exception
     */
    protected function prepareComposer()
    {
        if (!ini_get('allow_url_fopen')) {
            $key = 'xe';
            $config = [];
            $file = config_path(env('APP_ENV', 'production').'/'.$key.'.php');

            if (is_file($file)) {
                $config = include $file;
            }

            $config['console_allow_url_fopen'] = false;
            config_file_generate($key, $config);

            throw new \Exception(
                'allow_url_fopen is turned off. allow_url_fopen must be enabled in php.ini for executing this command.'
            );
        }

        $files = [
            storage_path('app/composer.plugins.json'),
            storage_path('app/operations.json'),
            base_path('composer.lock'),
            base_path('plugins/'),
            base_path('vendor/'),
            base_path('vendor/composer/installed.json'),
        ];

        // file permission check
        $this->warn(' Checking file permission: ');

        foreach ($files as $file) {
            $type = is_dir($file) ? 'directory' : 'file';
            $this->getOutput()->write(" $file - ");

            if (!is_writable($file)) {
                throw new \RuntimeException("Composer needs write permission for the $type [$file].");
            }

            $this->info('passed');
        }

        // composer home check
        $this->checkComposerHome();
    }

    /**
     * checkComposerHome
     *
     * @return void
     * @throws \Exception
     */
    protected function checkComposerHome()
    {
        $this->line('');
        $this->warn(" Checking COMPOSER_HOME environment variable: ");

        $home = app('xe.config')->get('plugin')->get('composer_home') ?: Platform::getEnv('COMPOSER_HOME');

        if (!$home && !Platform::getEnv(Platform::isWindows() ? 'APPDATA' : 'HOME')) {
            throw new \RuntimeException(
                'COMPOSER_HOME must be set for Composer to run correctly. Set it at '.route('settings.setting.edit')
            );
        }

        $this->info("  passed");
    }

    /**
     * runComposer
     *
     * @param array                       $inputs
     * @param bool                        $skipPlugin
     * @param OutputInterface|string|null $output
     * @return int
     * @throws \Exception
     */
    protected function runComposer($inputs, $skipPlugin = false, $output = null)
    {
        if (!defined('__RUN_IN_ARTISAN__')) {
            define('__RUN_IN_ARTISAN__', true);
        }

        if ($skipPlugin && !defined('__XE_PLUGIN_SKIP__')) {
            define('__XE_PLUGIN_SKIP__', true);
        }

        $config = app('xe.config')->get('plugin');
        $environment = [];

        if ($home = $config->get('composer_home')) {
            $environment['COMPOSER_HOME'] = $home;
        }

        if (config('xe.composer_no_cache') === true) {
            $environment['COMPOSER_CACHE_DIR'] = Platform::isWindows() ? 'nul' : '/dev/null';
        }

        $input = new ArrayInput($inputs);
        $input->setInteractive(false);
        $output ??= 'logs/composer-'.Carbon::now()->format('YmdHis').'.log';

        if (is_string($output)) {
            $stream = fopen(storage_path($output), 'ab');
            $output = new StreamOutput($stream);
        }

        $directory = getcwd();
        $memoryLimit = ini_set('memory_limit', '-1');
        $previous = [];

        try {
            foreach ($environment as $name => $value) {
                $previous[$name] = Platform::getEnv($name);
                Platform::putEnv($name, $value);
            }

            Composer::setPackagistToken($config->get('site_token') ?: null);
            $application = new Application();
            $application->setAutoExit(false);

            return $application->run($input, $output);
        } finally {
            Composer::setPackagistToken(null);

            foreach ($previous as $name => $value) {
                $value === false ? Platform::clearEnv($name) : Platform::putEnv($name, $value);
            }

            if ($directory !== false && getcwd() !== $directory) {
                chdir($directory);
            }

            if ($memoryLimit !== false) {
                ini_set('memory_limit', $memoryLimit);
            }

            if (isset($stream)) {
                fclose($stream);
            }
        }
    }
}
