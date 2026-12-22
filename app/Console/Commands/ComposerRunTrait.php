<?php

/**
 * ComposerRunTrait.php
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
use Composer\Util\Platform;
use Exception;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Xpressengine\Installer\XpressengineInstaller;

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
     * Check the PHP settings and writable paths required by Composer.
     *
     * @return void
     *
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     * @throws Exception
     */
    protected function prepareComposer()
    {
        if (! ini_get('allow_url_fopen')) {
            $key = 'xe';
            $file = config_path(config('app.env', 'production').'/'.$key.'.php');
            $config = is_file($file) ? (include $file) : [];

            $config['console_allow_url_fopen'] = false;
            config_file_generate($key, $config);

            throw new Exception(
                'allow_url_fopen is turned off. allow_url_fopen must be enabled in php.ini for executing this command.',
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

        $this->warn(' Checking file permission: ');

        foreach ($files as $file) {
            $this->getOutput()->write(" {$file} - ");

            if (! is_writable($file)) {
                $type = is_dir($file) ? 'directory' : 'file';
                throw new RuntimeException("Composer needs write permission for the {$type} [{$file}].");
            }

            $this->info('passed');
        }

        $this->checkComposerHome();
    }

    /**
     * Ensure Composer can resolve its home directory.
     *
     * @return void
     *
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function checkComposerHome()
    {
        $this->line('');
        $this->warn(' Checking COMPOSER_HOME environment variable: ');

        $home = app('xe.config')->get('plugin')->get('composer_home') ?: Platform::getEnv('COMPOSER_HOME');

        if (! $home && ! Platform::getEnv(Platform::isWindows() ? 'APPDATA' : 'HOME')) {
            throw new RuntimeException(
                'COMPOSER_HOME must be set for Composer to run correctly. Set it at '.route('settings.setting.edit'),
            );
        }

        $this->info('  passed');
    }

    /**
     * Run Composer in a separate PHP process and return its exit code.
     *
     * @param  array  $inputs
     * @param  bool  $skipPlugin
     * @param  OutputInterface|string|null  $output  Output sink or log path relative to storage.
     * @return int
     *
     * @throws RuntimeException
     */
    protected function runComposer($inputs, $skipPlugin = false, $output = null)
    {
        $php = (new PhpExecutableFinder)->find(includeArgs: false);

        if (! $php || ! function_exists('proc_open')) {
            throw new RuntimeException('Composer requires PHP CLI and proc_open.');
        }

        $config = app('xe.config')->get('plugin');
        $environment = [];

        if ($home = $config->get('composer_home')) {
            $environment['COMPOSER_HOME'] = $home;
        }

        if (config('xe.composer_no_cache') === true) {
            $environment['COMPOSER_CACHE_DIR'] = Platform::isWindows() ? 'nul' : '/dev/null';
        }

        // Composer가 확보한 메모리는 명령이 끝나도 같은 PHP 프로세스에서 반환되지 않을 수 있다.
        $limit = Platform::getEnv('COMPOSER_MEMORY_LIMIT') ?: '512M';
        $output ??= 'logs/composer-'.Carbon::now()->format('YmdHis').'.log';
        $stream = null;
        $resultPath = null;

        try {
            if (is_string($output)) {
                $path = storage_path($output);
                $stream = fopen($path, 'ab');

                if ($stream === false) {
                    throw new RuntimeException("Cannot open Composer log file [{$path}].");
                }

                $output = new StreamOutput($stream);
            }

            // 플러그인 설치 결과는 일반 출력과 섞이지 않게 별도로 전달한다.
            if (! $skipPlugin && $inputs['command'] === 'update') {
                $resultPath = tempnam(sys_get_temp_dir(), 'xe-composer-');

                if ($resultPath === false) {
                    throw new RuntimeException('Cannot create Composer result file.');
                }
            }

            $input = json_encode([
                'inputs' => $inputs,
                'skipPlugin' => $skipPlugin,
                'token' => $config->get('site_token') ?: null,
                'resultPath' => $resultPath,
                'verbosity' => $output->getVerbosity(),
            ], JSON_THROW_ON_ERROR);

            $process = new Process(
                [
                    $php,
                    '-d',
                    'memory_limit='.$limit,
                    base_path('bootstrap/composer.php'),
                ],
                base_path(),
                $environment,
                $input,
                timeout: null,
            );

            $process->disableOutput();

            $code = $process->run(static function ($type, $chunk) use ($output) {
                $output->write($chunk, false, OutputInterface::OUTPUT_RAW);
            });

            if ($code === 0 && $resultPath !== null) {
                [XpressengineInstaller::$changed, XpressengineInstaller::$failed] = json_decode(
                    file_get_contents($resultPath),
                    true,
                    flags: JSON_THROW_ON_ERROR,
                );
            }

            return $code;
        } finally {
            if (! empty($resultPath) && is_file($resultPath)) {
                unlink($resultPath);
            }

            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
