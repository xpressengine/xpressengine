<?php

/**
 * Class PluginSandboxTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class PluginSandboxTestCase
 *
 * @category    Support
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PluginSandboxTestCase extends TestCase
{
    use DatabaseTransactions;

    protected PluginHandler $handler;

    protected Operator $operator;

    protected ComposerFileWriter $writer;

    private string $storage;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-plugin-command-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/logs', 0700, true);

        $this->app->useStoragePath($this->directory);

        mkdir(storage_path('privates'));
        mkdir(storage_path('plugins'));

        $this->app->instance('path.privates', storage_path('privates'));
        $this->app->instance('path.plugins', storage_path('plugins'));

        $scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            plugins_path(),
            base_path(),
        );

        $this->handler = new PluginHandler(
            new PluginRepository(app('files'), $scanner, storage_path('plugins.php')),
            app(PluginProvider::class),
            app('view'),
            app(PluginRegister::class),
            $this->app,
        );

        $this->handler->setConfig(app(ConfigManager::class));

        $this->operator = new Operator(storage_path('operations.json'));
        $this->writer = new ComposerFileWriter(storage_path('composer.plugins.json'), $scanner);
        $this->app->instance(ComposerFileWriter::class, $this->writer);

        $this->writer
            ->addRequire('vendor/updated', '1.0')
            ->addRequire('vendor/removed', '1.0')
            ->write(true);

        $this->writer->addRequire('vendor/retained', '3.0')->write();
    }

    protected function createPluginFixture(string $id, array $require = []): void
    {
        $path = plugins_path($id);
        mkdir($path);

        file_put_contents($path.'/composer.json', json_encode(
            [
                'name' => 'vendor/'.$id,
                'version' => '1.0',
                'require' => (object) $require,
            ],
            JSON_THROW_ON_ERROR,
        ));

        file_put_contents(
            $path.'/plugin.php',
            '<?php class XeFixture'.ucfirst($id)
            .' extends \\Xpressengine\\Plugin\\AbstractPlugin { public function boot() {} }',
        );
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->storage);

        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }
}
