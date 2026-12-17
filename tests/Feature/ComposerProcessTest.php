<?php

namespace Tests\Feature;

use App\Console\Commands\ComposerRunTrait;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Xpressengine\Plugin\Composer\Composer;

class ComposerProcessTest extends TestCase
{
    public function testFirstInstallFailsWithoutDiscardingMissingSiteRequirements(): void
    {
        $runner = new class
        {
            use ComposerRunTrait { runComposer as public; }
        };

        $dir = sys_get_temp_dir().'/xe-merge-'.bin2hex(random_bytes(8));
        mkdir($dir.'/storage/app', 0700, true);
        $output = new BufferedOutput;
        $plugin = 'wikimedia/composer-merge-plugin';
        $settings = 'storage/app/composer.plugins.json';
        $root = [
            'name' => 'xe/merge-test',
            'repositories' => [
                ['type' => 'path', 'url' => base_path('vendor/'.$plugin)],
                ['packagist.org' => false],
            ],
            'require' => [$plugin => '*@dev'],
            'config' => ['allow-plugins' => [$plugin => true]],
            'extra' => ['merge-plugin' => ['include' => [$settings]]],
            'scripts' => ['post-install-cmd' => Composer::class.'::postInstall'],
        ];

        try {
            file_put_contents($dir.'/composer.json', json_encode($root, JSON_THROW_ON_ERROR));
            // 잠금 파일만 준비해 첫 install에서 merge-plugin 자체가 설치되도록 한다.
            $code = $runner->runComposer([
                'command' => 'update',
                '--working-dir' => $dir,
                '--no-install' => true,
            ], false, $output);
            $this->assertSame(0, $code, $output->fetch());
            $lock = file_get_contents($dir.'/composer.lock');

            $request = '{"require":{"site/missing-plugin":"1.0.0"}}';
            file_put_contents($dir.'/'.$settings, $request);
            $code = $runner->runComposer([
                'command' => 'install',
                '--working-dir' => $dir,
                '--no-dev' => true,
            ], false, $output);

            $this->assertNotSame(0, $code);
            $this->assertStringContainsString('lock file does not satisfy site/missing-plugin', $output->fetch());
            $this->assertSame($lock, file_get_contents($dir.'/composer.lock'));
            $this->assertSame($request, file_get_contents($dir.'/'.$settings));
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }

    public function testSolverFailureAndRetryPreserveTheCallerEnvironment(): void
    {
        $runner = new class
        {
            use ComposerRunTrait { runComposer as public; }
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
            'repositories' => [['packagist.org' => false]],
            'require' => ['xe/missing-package' => '1.0.0'],
            'autoload' => ['classmap' => ['Probe.php']],
            'scripts' => ['post-autoload-dump' => 'ComposerProcessProbe::record'],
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
            file_put_contents($dir.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $this->assertSame(2, $runner->runComposer($inputs, true, $output));
            $this->assertStringContainsString('xe/missing-package', $output->fetch());
            $this->assertFileDoesNotExist($dir.'/composer.lock');
            $this->assertSame($before, $environment());

            unset($manifest['require']);
            file_put_contents($dir.'/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $this->assertSame(0, $runner->runComposer($inputs, false, $output), $output->fetch());
            [$pid, $skip] = json_decode(file_get_contents($dir.'/result.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertNotSame(getmypid(), $pid);
            $this->assertFalse($skip);
            $this->assertFileExists($dir.'/composer.lock');
            $this->assertSame($before, $environment());
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }
}
