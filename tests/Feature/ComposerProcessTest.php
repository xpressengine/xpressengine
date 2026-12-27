<?php

/**
 * Class ComposerProcessTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Console\Commands\Operation\Concerns\RunsComposer;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Mockery;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;

/**
 * Class ComposerProcessTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComposerProcessTest extends TestCase
{
    public function test_store_auth_precedes_updates_and_installs(): void
    {
        $runner = new class
        {
            use RunsComposer { runComposer as public; }
        };

        $dir = sys_get_temp_dir().'/xe-composer-auth-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);

        $manager = app(ConfigManager::class);
        $token = 'xe-test-token-'.bin2hex(random_bytes(8));
        $config = Mockery::mock($manager);
        $config->shouldReceive('get')
            ->with('plugin')
            ->twice()
            ->andReturn(new Repository(['site_token' => $token]));

        $scripts = $this->composerScripts();

        $manifest = [
            'name' => 'xe/authentication-test',
            'repositories' => [
                [
                    'packagist.org' => false,
                ],
            ],
            'autoload' => [
                'classmap' => [
                    'Probe.php',
                ],
            ],
            'scripts' => [],
        ];

        foreach ([
            'pre-update-cmd',
            'pre-install-cmd',
        ] as $event) {
            $manifest['scripts'][$event] = [
                ...($scripts[$event] ?? []),
                'ComposerAuthenticationProbe::record',
            ];
        }

        try {
            $this->app->instance(ConfigManager::class, $config);

            file_put_contents(
                $dir.'/composer.json',
                json_encode($manifest, JSON_THROW_ON_ERROR),
            );

            file_put_contents($dir.'/expected-token-hash', hash('sha256', $token));
            file_put_contents($dir.'/Probe.php', <<<'PHP'
<?php
class ComposerAuthenticationProbe
{
    public static function record(\Composer\Script\Event $event)
    {
        $io = $event->getIO();
        $authenticated = $io->hasAuthentication('store.xehub.io')
            && hash('sha256', $io->getAuthentication('store.xehub.io')['username'])
                === file_get_contents(__DIR__.'/expected-token-hash')
            && $io->getAuthentication('store.xehub.io')['password'] === null;
        file_put_contents(__DIR__.'/result.json', json_encode([$event->getName(), $authenticated]));
    }
}
PHP);

            foreach ([
                'update',
                'install',
            ] as $command) {
                $output = new BufferedOutput;

                $code = $runner->runComposer(
                    [
                        'command' => $command,
                        '--working-dir' => $dir,
                    ],
                    true,
                    $output,
                );

                $log = $output->fetch();

                $this->assertSame(0, $code, $log);

                $this->assertSame(
                    [
                        'pre-'.$command.'-cmd',
                        true,
                    ],
                    json_decode(
                        file_get_contents($dir.'/result.json'),
                        true,
                        512,
                        JSON_THROW_ON_ERROR,
                    ),
                );

                self::assertStringNotContainsString($token, $log);

                foreach (['composer.json', 'composer.lock'] as $artifact) {
                    $path = $dir.'/'.$artifact;

                    self::assertFileExists($path);
                    self::assertStringNotContainsString($token, file_get_contents($path), $artifact);
                }

                self::assertFileDoesNotExist($dir.'/auth.json');

                unlink($dir.'/result.json');
            }
        } finally {
            $this->app->instance(ConfigManager::class, $manager);

            (new Filesystem)->deleteDirectory($dir);
        }
    }

    public function test_failed_install_keeps_missing_plugin_request(): void
    {
        $runner = new class
        {
            use RunsComposer { runComposer as public; }
        };

        $dir = sys_get_temp_dir().'/xe-merge-'.bin2hex(random_bytes(8));
        mkdir($dir.'/storage/app', 0700, true);

        $output = new BufferedOutput;
        $plugin = 'wikimedia/composer-merge-plugin';
        $settings = 'storage/app/composer.plugins.json';

        $root = [
            'name' => 'xe/merge-test',
            'repositories' => [
                [
                    'type' => 'path',
                    'url' => base_path('vendor/'.$plugin),
                ],
                [
                    'packagist.org' => false,
                ],
            ],
            'require' => [
                $plugin => '*@dev',
            ],
            'config' => [
                'allow-plugins' => [
                    $plugin => true,
                ],
            ],
            'extra' => [
                'merge-plugin' => [
                    'include' => [
                        $settings,
                    ],
                ],
            ],
            'scripts' => [
                'post-install-cmd' => $this->composerScripts()['post-install-cmd'],
            ],
        ];

        try {
            file_put_contents($dir.'/composer.json', json_encode($root, JSON_THROW_ON_ERROR));

            // 잠금 파일만 준비해 첫 install에서 merge-plugin 자체가 설치되도록 한다.
            $code = $runner->runComposer(
                [
                    'command' => 'update',
                    '--working-dir' => $dir,
                    '--no-install' => true,
                ],
                false,
                $output,
            );

            $this->assertSame(0, $code, $output->fetch());

            $lock = file_get_contents($dir.'/composer.lock');

            $request = '{"require":{"site/missing-plugin":"1.0.0"}}';
            file_put_contents($dir.'/'.$settings, $request);

            $code = $runner->runComposer(
                [
                    'command' => 'install',
                    '--working-dir' => $dir,
                    '--no-dev' => true,
                ],
                false,
                $output,
            );

            $this->assertNotSame(0, $code);
            $this->assertStringContainsString(
                'lock file does not satisfy site/missing-plugin',
                $output->fetch(),
            );
            $this->assertSame($lock, file_get_contents($dir.'/composer.lock'));
            $this->assertSame($request, file_get_contents($dir.'/'.$settings));
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }

    public function test_solver_retry_preserves_caller_environment(): void
    {
        $runner = new class
        {
            use RunsComposer { runComposer as public; }
        };

        $dir = sys_get_temp_dir().'/xe-composer-'.bin2hex(random_bytes(8));
        mkdir($dir, 0700);

        $environment = static fn () => [
            getcwd(),
            ini_get('memory_limit'),
            getenv('COMPOSER_HOME'),
            getenv('COMPOSER_CACHE_DIR'),
            defined('__RUN_IN_ARTISAN__'),
            defined('__XE_PLUGIN_SKIP__'),
        ];

        $before = $environment();

        $inputs = [
            'command' => 'update',
            '--working-dir' => $dir,
        ];

        $output = new BufferedOutput;

        $manifest = [
            'name' => 'xe/isolated-update',
            'version' => '1.0.0',
            'repositories' => [
                [
                    'packagist.org' => false,
                ],
            ],
            'require' => [
                'xe/missing-package' => '1.0.0',
            ],
            'autoload' => [
                'classmap' => [
                    'Probe.php',
                ],
            ],
            'scripts' => [
                'post-autoload-dump' => 'ComposerProcessProbe::record',
            ],
        ];

        try {
            file_put_contents($dir.'/Probe.php', <<<'PHP'
<?php
class ComposerProcessProbe
{
    public static function record()
    {
        file_put_contents(__DIR__.'/result.json', json_encode([getmypid(), defined('__XE_PLUGIN_SKIP__')]));
    }
}
PHP);

            file_put_contents(
                $dir.'/composer.json',
                json_encode($manifest, JSON_THROW_ON_ERROR),
            );

            $failedOutput = new BufferedOutput;

            $this->assertSame(2, $runner->runComposer($inputs, true, $failedOutput));
            $this->assertStringContainsString('xe/missing-package', $failedOutput->fetch());
            $this->assertFileDoesNotExist($dir.'/composer.lock');
            $this->assertSame($before, $environment());

            unset($manifest['require']);

            file_put_contents(
                $dir.'/composer.json',
                json_encode($manifest, JSON_THROW_ON_ERROR),
            );

            $this->assertSame(
                0,
                $runner->runComposer($inputs, false, $output),
                $output->fetch(),
            );

            [$pid, $skip] = json_decode(
                file_get_contents($dir.'/result.json'),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );

            $this->assertNotSame(getmypid(), $pid);
            $this->assertFalse($skip);
            $this->assertFileExists($dir.'/composer.lock');

            $showOutput = new BufferedOutput;

            $this->assertSame(0, $runner->runComposer(
                [
                    'command' => 'show',
                    '--working-dir' => $dir,
                    '--self' => true,
                    '--format' => 'json',
                ],
                true,
                $showOutput,
            ));
            // runComposer combines Composer diagnostics (including Xdebug warnings) and JSON.
            $this->assertSame(
                1,
                preg_match('/^\{.*\}\r?$/ms', $showOutput->fetch(), $matches),
            );

            $package = json_decode($matches[0], true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame($manifest['name'], $package['name']);
            $this->assertSame($before, $environment());
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }

    private function composerScripts(): array
    {
        return json_decode(
            file_get_contents(base_path('composer.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        )['scripts'];
    }
}
