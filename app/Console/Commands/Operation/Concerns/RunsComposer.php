<?php

/**
 * Trait RunsComposer
 *
 * @category    Commands
 * @package     App\Console\Commands\Operation\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Operation\Concerns;

use Carbon\Carbon;
use Composer\Util\Platform;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Console\View\Components\Factory;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Installer\XpressengineInstaller;

/**
 * Trait RunsComposer
 *
 * @mixin Command
 * @property Factory $components The console components supplied by the command host.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
trait RunsComposer
{
    /**
     * Check the PHP settings and writable paths required by Composer.
     *
     * @return void
     *
     * @throws Exception
     */
    protected function prepareComposer(): void
    {
        // Composer가 원격 저장소 통신에 사용할 최소 HTTP 전송 수단(curl 또는 URL wrapper)을 확인합니다.
        $this->components->task(
            description: 'Check HTTP transport',
            task: fn () => $this->ensureHttpTransportAvailable(),
        );

        $this->checkComposerWritablePaths();

        // Composer가 캐시와 인증 파일을 저장할 홈 디렉터리를 계산할 수 있는지 확인합니다.
        $this->components->task(
            description: 'Check COMPOSER_HOME',
            task: fn () => $this->checkComposerHome(),
        );
    }

    /**
     * Ensure Composer can resolve its home directory.
     *
     * @return void
     */
    protected function checkComposerHome(): void
    {
        if ($this->resolveComposerHome() !== null) {
            return;
        }

        throw new RuntimeException(
            'COMPOSER_HOME must be set for Composer to run correctly. Set it at '.route('settings.setting.edit'),
        );
    }

    /**
     * Run Composer in a separate PHP process and return its exit code.
     *
     * @param array $inputs
     * @param bool $skipPlugin
     * @param OutputInterface|string|null $output Output sink or log path relative to storage.
     * @return int
     *
     * @throws RuntimeException
     */
    protected function runComposer(
        array $inputs,
        bool $skipPlugin = false,
        OutputInterface|string|null $output = null,
    ): int {
        $php = (new PhpExecutableFinder)->find(includeArgs: false);

        if (! $php || ! function_exists('proc_open')) {
            throw new RuntimeException('Composer requires PHP CLI and proc_open.');
        }

        $config = app(ConfigManager::class)->get('plugin');
        $environment = [];

        if ($home = $config->get('composer_home')) {
            $environment['COMPOSER_HOME'] = $home;
        }

        if (config('xe.composer_no_cache') === true) {
            $environment['COMPOSER_CACHE_DIR'] = Platform::isWindows() ? 'nul' : '/dev/null';
        }

        // Composer가 확보한 메모리는 명령이 끝나도 같은 PHP 프로세스에서 반환되지 않을 수 있다.
        $limit = Platform::getEnv('COMPOSER_MEMORY_LIMIT') ?: '512M';
        $output ??= $this->defaultComposerLogPath();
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

    protected function resolveComposerHome(): ?string
    {
        return app(ConfigManager::class)->get('plugin')->get('composer_home')
            ?: Platform::getEnv('COMPOSER_HOME')
            ?: Platform::getEnv(Platform::isWindows() ? 'APPDATA' : 'HOME')
            ?: null;
    }

    private function ensureHttpTransportAvailable(): void
    {
        if (extension_loaded('curl') || ini_get('allow_url_fopen')) {
            return;
        }

        $configKey = 'xe';
        $environmentConfig = [];

        $environment = config('app.env', 'production');
        $configDirectory = sprintf('%s/%s', config_path(), $environment);

        $configFilePath = sprintf('%s/%s.php', $configDirectory, $configKey);

        if (file_exists($configFilePath)) {
            $environmentConfig = include $configFilePath;
        }

        // 콘솔 Composer 실행이 막힌 원인을 환경 설정에 기록해 관리자 화면에서 바로 확인할 수 있게 한다.
        $environmentConfig['console_allow_url_fopen'] = false;

        config_file_generate($configKey, $environmentConfig);

        throw new Exception(
            'Composer requires either the curl extension or allow_url_fopen to access remote repositories.',
        );
    }

    private function checkComposerWritablePaths(): void
    {
        $root = base_path().DIRECTORY_SEPARATOR;

        foreach ($this->composerWritablePaths() as $writablePath) {
            $label = str_starts_with($writablePath, $root) ? substr($writablePath, strlen($root)) : $writablePath;
            $this->components->task(
                "Check writable {$label}",
                fn () => $this->assertComposerPathWritable($writablePath),
            );
        }
    }

    private function composerWritablePaths(): array
    {
        return [
            storage_path('app/composer.plugins.json'),
            storage_path('app/operations.json'),
            base_path('composer.lock'),
            base_path('plugins/'),
            base_path('vendor/'),
            base_path('vendor/composer/installed.json'),
        ];
    }

    private function assertComposerPathWritable(string $composerPath): void
    {
        $pathType = is_dir($composerPath) ? 'directory' : 'file';

        if (! is_writable($composerPath)) {
            throw new Exception(
                "Write permission is required for [{$composerPath}] {$pathType}.",
            );
        }
    }

    private function defaultComposerLogPath(): string
    {
        $composerLogTimestamp = Carbon::now()->format(
            'YmdHis',
        );

        return "logs/composer-{$composerLogTimestamp}.log";
    }
}
