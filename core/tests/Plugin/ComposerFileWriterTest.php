<?php

/**
 * Class ComposerFileWriterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Illuminate\Filesystem\Filesystem;
use JsonException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use UnexpectedValueException;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class ComposerFileWriterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComposerFileWriterTest extends TestCase
{
    private string $directory;

    private string $file;

    private PluginScanner $scanner;

    public function test_corrupt_settings_allow_lazy_read_and_repair(): void
    {
        file_put_contents($this->file, '{broken');

        $writer = new ComposerFileWriter($this->file, $this->scanner);

        $this->assertSame($this->file, $writer->getPath());

        try {
            $writer->addRequire('vendor/b', '1.0')->write();

            $this->fail('Invalid settings were overwritten.');
        } catch (JsonException $e) {
            $this->assertStringContainsString($this->file, $e->getMessage());
            $this->assertSame('{broken', file_get_contents($this->file));
        }

        file_put_contents($this->file, '{"require":{"vendor/a":"2.0"}}');

        $this->assertSame('2.0', $writer->get('require.vendor/a'));
    }

    public function test_empty_path_reads_root_without_mutation(): void
    {
        $writer = new ComposerFileWriter($this->file, $this->scanner);
        $writer->set('extra.site', 'default');
        $writer->set('', 'ignored');
        $writer->write(true);

        $reloaded = new ComposerFileWriter($this->file, $this->scanner);

        $this->assertSame(
            [
                'extra' => [
                    'site' => 'default',
                ],
            ],
            $reloaded->get(''),
        );
    }

    public function test_rollback_restores_file_or_absence(): void
    {
        $writer = new ComposerFileWriter($this->file, $this->scanner);
        $writer->addRequire('vendor/a', '1.0')->write();
        $writer->rollback();

        $this->assertFileDoesNotExist($this->file);

        $original = "{\"require\":{},\"extra\":{}}\n";
        file_put_contents($this->file, $original);

        $writer->load(true);
        $writer->addRequire('vendor/a', '1.0')->write();
        $writer->rollback();

        $this->assertSame($original, file_get_contents($this->file));
    }

    public function test_rollback_respects_concurrent_writes(): void
    {
        $first = new ComposerFileWriter($this->file, $this->scanner);
        $first->addRequire('vendor/a', '1.0')->write();

        $other = new ComposerFileWriter($this->file, $this->scanner);
        $other->addRequire('vendor/b', '2.0')->write(true);

        $saved = file_get_contents($this->file);

        try {
            $first->rollback();

            $this->fail('A stale rollback replaced another writer’s configuration.');
        } catch (RuntimeException) {
            $this->assertSame($saved, file_get_contents($this->file));

            $first->load(true);

            $this->assertSame('2.0', $first->get('require.vendor/b'));
        }
    }

    public function test_sync_rebuilds_only_package_maps(): void
    {
        $writer = new ComposerFileWriter($this->file, $this->scanner);
        $writer->reset()->write(true);

        $config = json_decode(
            file_get_contents($this->file),
            false,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertEquals((object) [], $config->require);
        $this->assertEquals((object) [], $config->replace);

        $writer->set('extra.site', '사이트');
        $writer->addRequire('vendor/removed', '1.0')->write(true);

        $plugin = $this->directory.'/plugins/example';
        mkdir($plugin);

        file_put_contents($plugin.'/plugin.php', '<?php class ExamplePlugin {}');
        file_put_contents(
            $plugin.'/composer.json',
            '{"name":"vendor/plugin.name","version":"1.0"}',
        );

        $writer->reset()->write(true);

        $this->assertSame(['vendor/plugin.name' => '1.0'], $writer->get('require'));

        mkdir($plugin.'/vendor');

        $writer->reset()->write(true);

        $this->assertSame([], $writer->get('require'));
        $this->assertSame(['vendor/plugin.name' => '*'], $writer->get('replace'));

        rmdir($plugin.'/vendor');

        file_put_contents(
            $plugin.'/composer.json',
            '{"name":"vendor/plugin.name","version":"2.0"}',
        );

        $writer->reset()->write(true);

        $reloaded = new ComposerFileWriter($this->file, $this->scanner);

        $this->assertSame(['vendor/plugin.name' => '2.0'], $reloaded->get('require'));
        $this->assertSame([], $reloaded->get('replace'));
        $this->assertSame('사이트', $reloaded->get('extra.site'));
    }

    public function test_edits_and_rollback_keep_literal_names(): void
    {
        $writer = new ComposerFileWriter($this->file, $this->scanner);
        $writer
            ->addRequire('vendor/a.b', '1.0')
            ->addRequire('vendor/c', '3.0')
            ->write(true);

        $this->assertSame('1.0', $writer->get('require.vendor/a.b'));

        $writer->set('require.vendor/a.b', '2.0');
        $writer->addRequire('vendor/d.e', '1.0')
            ->removeRequire('vendor/d.e');

        $writer->setUpdateMode(['vendor/a.b']);
        $writer->write();

        $this->assertSame(
            [
                'vendor/a.b' => '2.0',
                'vendor/c' => '>=3.0',
            ],
            $writer->get('require'),
        );

        $writer->rollback();
        $writer->load();

        $this->assertSame(
            [
                'vendor/a.b' => '1.0',
                'vendor/c' => '3.0',
            ],
            $writer->get('require'),
        );
    }

    public function test_rollback_spares_malformed_reload(): void
    {
        $writer = new ComposerFileWriter($this->file, $this->scanner);
        $writer->addRequire('vendor/a', '1.0')->write();

        file_put_contents($this->file, '{broken');

        try {
            $writer->load(true);

            $this->fail('Malformed JSON was accepted.');
        } catch (JsonException) {
            $writer->rollback();

            $this->assertSame('{broken', file_get_contents($this->file));
        }
    }

    public function test_invalid_metadata_preserves_settings(): void
    {
        $original = '{"require":{"vendor/a":"1.0"}}';
        file_put_contents($this->file, $original);

        $plugin = $this->directory.'/plugins/example';
        mkdir($plugin);

        file_put_contents($plugin.'/plugin.php', '<?php class ExamplePlugin {}');
        file_put_contents($plugin.'/composer.json', '{broken');

        $writer = new ComposerFileWriter($this->file, $this->scanner);

        try {
            $writer->reset()->write(true);

            $this->fail('Malformed plugin metadata was accepted.');
        } catch (UnexpectedValueException) {
            $this->assertSame($original, file_get_contents($this->file));
        }
    }

    public function test_write_failures_preserve_rollback_snapshot(): void
    {
        $original = '{"require":{"vendor/a":"1.0"}}';
        file_put_contents($this->file, $original);

        $writer = new ComposerFileWriter($this->file, $this->scanner);

        try {
            $writer->addRequire('vendor/a', "\xff")->write(true);

            $this->fail('Invalid UTF-8 was written.');
        } catch (JsonException) {
            $this->assertSame($original, file_get_contents($this->file));
        }

        // 읽어 둔 파일이 다른 작업으로 이동한 경우에도 권한에 관계없이 쓰기가 실패한다.
        rename($this->file, $this->file.'.old');

        mkdir($this->file);

        try {
            $writer->addRequire('vendor/a', '2.0')->write(true);

            $this->fail('A directory was replaced with a file.');
        } catch (RuntimeException) {
            $writer->rollback();

            $this->assertSame(['vendor/a' => '1.0'], $writer->get('require'));
            $this->assertSame($original, file_get_contents($this->file.'.old'));
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/xe-composer-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/plugins', 0700, true);

        $this->file = $this->directory.'/composer.plugins.json';

        $this->scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            $this->directory.'/plugins',
            $this->directory,
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }
}
