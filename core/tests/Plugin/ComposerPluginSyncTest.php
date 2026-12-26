<?php

declare(strict_types=1);

namespace Xpressengine\Tests\Plugin;

use Composer\Console\Application;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ComposerPluginSyncTest extends TestCase
{
    private string $directory;

    private string $settings;

    public function test_only_commands_that_install_packages_sync_plugin_requests(): void
    {
        foreach (['update', 'install'] as $command) {
            $this->runComposer($command, ['--dry-run' => true]);
            self::assertFileDoesNotExist($this->settings);
        }

        $request = '{"require":{"site/pending-plugin":"1.0.0"},"extra":{"site":"main"}}';
        file_put_contents($this->settings, $request);
        $this->runComposer('update', ['--no-install' => true]);
        self::assertFileExists($this->directory.'/composer.lock');
        self::assertSame($request, file_get_contents($this->settings));

        $this->runComposer('install', ['--download-only' => true]);
        self::assertSame($request, file_get_contents($this->settings));

        // A normal install in the same process must not inherit the previous command's options.
        $plugin = $this->directory.'/plugins/example';
        mkdir($plugin, 0700, true);
        file_put_contents($plugin.'/plugin.php', '<?php class ExamplePlugin {}');
        file_put_contents($plugin.'/composer.json', '{"name":"site/example","version":"2.0.0"}');
        $this->runComposer('install');
        $settings = json_decode(file_get_contents($this->settings), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['site/example' => '2.0.0'], $settings['require']);
        self::assertSame('main', $settings['extra']['site']);

        mkdir($plugin.'/vendor');
        $this->runComposer('update');
        $settings = json_decode(file_get_contents($this->settings), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $settings['require']);
        self::assertSame(['site/example' => '*'], $settings['replace']);
    }

    public function test_empty_initial_install_keeps_bundled_plugin_requests_for_retry(): void
    {
        file_put_contents($this->settings, '{"require":{}}');
        $this->runComposer('update', [], 1);

        $settings = json_decode(file_get_contents($this->settings), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('*', $settings['require']['xpressengine-plugin/board']);
    }

    public function test_unchanged_settings_keep_their_original_contents(): void
    {
        touch($this->directory.'/storage/app/installed');
        $settings = '{"require":{},"replace":{},"extra":{"site":"main"}}';
        file_put_contents($this->settings, $settings);
        $this->runComposer('update');
        self::assertSame($settings, file_get_contents($this->settings));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/xe-composer-sync-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/storage/app', 0700, true);
        $this->settings = $this->directory.'/storage/app/composer.plugins.json';

        $root = json_decode(file_get_contents(dirname(__DIR__, 3).'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $manifest = [
            'name' => 'xe/plugin-sync-test',
            'repositories' => [['packagist.org' => false]],
            'scripts' => array_intersect_key($root['scripts'], array_flip([
                'command',
                'post-install-cmd',
                'post-update-cmd',
            ])),
        ];
        file_put_contents($this->directory.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }

    private function runComposer(string $command, array $options = [], int $expectedCode = 0): void
    {
        $application = new Application;
        $application->setAutoExit(false);
        $output = new BufferedOutput;
        $code = $application->run(new ArrayInput([
            'command' => $command,
            '--working-dir' => $this->directory,
            '--no-interaction' => true,
            '--no-plugins' => true,
            ...$options,
        ]), $output);

        self::assertSame($expectedCode, $code, $output->fetch());
    }
}
