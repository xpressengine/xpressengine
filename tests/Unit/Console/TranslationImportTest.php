<?php

/**
 * Class TranslationImportTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\Translation\ImportTranslationsCommand;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Xpressengine\Translation\Translator;

/**
 * Class TranslationImportTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationImportTest extends TestCase
{
    private Filesystem $files;

    private string $root;

    private string $originalBase;

    public function test_directory_import_forwards_force_for_php(): void
    {
        $directory = $this->root.'/plugins/fixture/langs';
        $this->files->put($directory.'/en.php', '<?php return [];');
        $this->files->put($directory.'/ko.PHP', '<?php return [];');
        $this->files->put($directory.'/notes.txt', 'not a translation source');

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldReceive('putFromLangDataSource')
            ->once()
            ->with('fixture', $directory.'/en.php', true);
        $translator->shouldReceive('putFromLangDataSource')
            ->once()
            ->with('fixture', $directory.'/ko.PHP', true);
        $translator->shouldNotReceive('importLaravel');

        $this->assertSame(Command::SUCCESS, $this->tester($translator)->execute([
            'name' => 'fixture',
            '--force' => true,
        ]));
    }

    public function test_external_symlink_blocks_entire_import(): void
    {
        $directory = $this->root.'/plugins/fixture/langs';
        $this->files->put($directory.'/en.php', '<?php return [];');
        $this->files->put($this->root.'/outside.php', '<?php return [];');

        symlink($this->root.'/outside.php', $directory.'/external.php');

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldNotReceive('putFromLangDataSource');
        $translator->shouldNotReceive('importLaravel');
        $tester = $this->tester($translator);

        $this->assertSame(Command::FAILURE, $tester->execute(['name' => 'fixture']));
        $this->assertStringContainsString('Invalid path.', $tester->getDisplay());
    }

    public function test_explicit_source_outside_plugin_is_rejected(): void
    {
        $this->files->put($this->root.'/outside.php', '<?php return [];');

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldNotReceive('putFromLangDataSource');
        $translator->shouldNotReceive('importLaravel');

        $this->assertSame(Command::FAILURE, $this->tester($translator)->execute([
            'name' => 'fixture',
            '--path' => 'outside.php',
        ]));
    }

    public function test_rejects_other_plugins_translation_paths(): void
    {
        $this->files->makeDirectory($this->root.'/plugins/other/langs', 0700, true);
        $this->files->put($this->root.'/plugins/other/langs/en.php', '<?php return [];');
        symlink($this->root.'/plugins/other', $this->root.'/plugins/alias');
        $this->files->makeDirectory($this->root.'/plugins/linked');
        symlink(
            $this->root.'/plugins/other/langs',
            $this->root.'/plugins/linked/langs',
        );

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldNotReceive('putFromLangDataSource');
        $translator->shouldNotReceive('importLaravel');

        foreach (['fixture/../other', 'alias', 'linked'] as $name) {
            $this->assertSame(
                Command::FAILURE,
                $this->tester($translator)
                    ->execute(['name' => $name]),
            );
        }
    }

    public function test_requires_php_sources_under_plugin_langs(): void
    {
        $source = 'plugins/fixture/langs/en.php';
        $this->files->put($this->root.'/'.$source, '<?php return [];');
        $this->files->put($this->root.'/plugins/fixture/langs/notes.txt', 'notes');
        $this->files->put($this->root.'/plugins/fixture/plugin.php', '<?php return [];');

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldReceive('putFromLangDataSource')
            ->once()
            ->with('fixture', $this->root.'/'.$source, false);

        foreach ([
            'plugins/fixture/langs/notes.txt',
            'plugins/fixture/langs/../plugin.php',
        ] as $path) {
            $this->assertSame(Command::FAILURE, $this->tester($translator)->execute([
                'name' => 'fixture',
                '--path' => $path,
            ]));
        }

        $this->assertSame(Command::SUCCESS, $this->tester($translator)->execute([
            'name' => 'fixture',
            '--path' => $source,
        ]));
    }

    public function test_sync_rejects_force_and_invalid_targets(): void
    {
        $this->files->put($this->root.'/plugins/fixture/langs/text.php', '<?php return [];');
        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);
        $translator->shouldNotReceive('catalog', 'putFromLangDataSource');

        foreach ([
            [
                '--force' => true,
            ],
            [
                '--path' => 'plugins/fixture/langs/text.php',
            ],
            [
                '--path' => 'plugins/fixture/langs/subdirectory',
            ],
            [
                'name' => '../fixture',
            ],
            [
                'name' => 'xe',
            ],
            [
                'name' => 'user',
            ],
        ] as $options) {
            $this->assertSame(Command::FAILURE, $this->tester($translator)->execute(
                $options + ['name' => 'fixture', '--sync' => true],
            ));
        }

        $this->files->put($this->root.'/outside.php', '<?php return [];');
        symlink(
            $this->root.'/outside.php',
            $this->root.'/plugins/fixture/langs/link.php',
        );

        $this->assertSame(Command::FAILURE, $this->tester($translator)->execute([
            'name' => 'fixture',
            '--sync' => true,
        ]));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->root = sys_get_temp_dir().'/xe-translation-import-'.bin2hex(random_bytes(8));
        $this->files->makeDirectory($this->root.'/plugins/fixture/langs', 0700, true);

        $this->root = realpath($this->root);
        $this->originalBase = $this->app->basePath();

        $this->app->setBasePath($this->root);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBase);

        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    private function tester(Translator $translator): CommandTester
    {
        $command = new ImportTranslationsCommand($translator, $this->files);
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }
}
