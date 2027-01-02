<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class AlignReleasePluginsTest extends TestCase
{
    private string $root;

    public function test_327_keeps_custom_pins_and_recognizes_its_own_release_defaults(): void
    {
        file_put_contents($this->root.'/storage/app/installed', '3.2.7');
        $this->prepare(
            ['board' => '1.0.21', 'comment' => '1.0.13', 'page' => '1.0.9'],
            ['board' => '1.0.28', 'comment' => '1.0.14', 'page' => '1.0.8'],
        );

        $preview = $this->align();
        self::assertStringContainsString('Manual review: xpressengine-plugin/board', $preview);
        self::assertStringContainsString('Manual review: xpressengine-plugin/page', $preview);
        self::assertSame($preview, $this->align('--apply'));
        $file = $this->root.'/storage/app/composer.plugins.json';
        self::assertSame([
            'xpressengine-plugin/board' => '1.0.21',
            'xpressengine-plugin/comment' => '1.0.14',
            'xpressengine-plugin/page' => '1.0.9',
        ], json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['require']);
    }

    public function test_only_release_defaults_move_and_a_second_run_preserves_the_backup(): void
    {
        $file = $this->root.'/storage/app/composer.plugins.json';
        $this->prepare(['board' => '1.0.21', 'page' => '1.0.7', 'comment' => '1.0.8'], [
            'board' => '1.0.26', 'page' => '1.0.7', 'comment' => '1.0.12', 'claim' => '1.0.8',
        ]);
        $original = file_get_contents($file);
        self::assertStringContainsString('board: 1.0.21 -> 1.0.26', $this->align());
        self::assertSame($original, file_get_contents($file));
        self::assertFileDoesNotExist($file.'.before-3.2.7');
        $this->align('--apply');
        self::assertSame([
            'xpressengine-plugin/board' => '1.0.26',
            'xpressengine-plugin/page' => '1.0.7',
            'xpressengine-plugin/comment' => '1.0.12',
        ], json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['require']);
        self::assertSame("0 changes.\n", $this->align('--apply'));
        self::assertSame($original, file_get_contents($file.'.before-3.2.7'));
    }

    public function test_custom_pins_replacements_and_private_sources_are_not_rewritten(): void
    {
        $this->prepare([
            'board' => '1.0.19', 'comment' => '^1.0', 'claim' => '1.0.4', 'page' => '1.0.7',
            'news_client' => '1.1.0', 'ckeditor' => '1.1.1', 'together' => '1.0.8', 'banner' => '1.0.9',
        ], [
            'board' => '1.0.26', 'comment' => '1.0.12', 'claim' => '1.0.8', 'page' => '1.0.9',
            'news_client' => '1.1.1', 'ckeditor' => '1.1.3', 'together' => '1.0.7', 'banner' => '1.0.10',
        ], ['xpressengine-plugin/claim' => '*'], ['banner']);
        mkdir($this->root.'/privates/other', 0700, true);
        file_put_contents($this->root.'/privates/other/composer.json', '{"name":"xpressengine-plugin/page"}');
        mkdir($this->root.'/plugins/ckeditor/vendor', 0700, true);
        file_put_contents($this->root.'/composer.user.json', '{"require":{"xpressengine-plugin/news_client":"1.1.0"}}');
        $file = $this->root.'/storage/app/composer.plugins.json';
        $original = file_get_contents($file);
        self::assertStringContainsString('Manual review: xpressengine-plugin/board', $this->align('--apply'));
        self::assertSame($original, file_get_contents($file));
        self::assertFileDoesNotExist($file.'.before-3.2.7');
    }

    #[TestWith(['3.2.4'])]
    #[TestWith(['3.2.5'])]
    public function test_early_release_pins_move_without_rewriting_custom_versions(string $version): void
    {
        file_put_contents($this->root.'/storage/app/installed', $version);
        $this->prepare([
            'banner' => '1.0.7', 'board' => '1.0.16', 'ckeditor' => '1.1.0',
            'comment' => '1.0.6', 'demo_import' => '1.0.3', 'page' => '1.0.5',
            'together' => '1.0.6', 'claim' => '1.0.3',
        ], [
            'banner' => '1.0.9', 'board' => '1.0.21', 'ckeditor' => '1.1.1',
            'comment' => '1.0.8', 'demo_import' => '1.0.4', 'page' => '1.0.7',
            'together' => '1.0.8', 'claim' => '1.0.4',
        ]);
        $file = $this->root.'/storage/app/composer.plugins.json';
        $original = file_get_contents($file);
        $preview = $this->align();
        self::assertStringContainsString('Manual review: xpressengine-plugin/claim', $preview);
        self::assertSame($original, file_get_contents($file));
        self::assertSame($preview, $this->align('--apply'));
        self::assertSame([
            'xpressengine-plugin/banner' => '1.0.9',
            'xpressengine-plugin/board' => '1.0.21',
            'xpressengine-plugin/ckeditor' => '1.1.1',
            'xpressengine-plugin/comment' => '1.0.8',
            'xpressengine-plugin/demo_import' => '1.0.4',
            'xpressengine-plugin/page' => '1.0.7',
            'xpressengine-plugin/together' => '1.0.8',
            'xpressengine-plugin/claim' => '1.0.3',
        ], json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['require']);
        self::assertStringContainsString('0 changes.', $this->align('--apply'));
        self::assertSame($original, file_get_contents($file.'.before-3.2.7'));
    }

    #[TestWith(['3.1.2'])]
    #[TestWith(['3.1.3'])]
    public function test_legacy_sites_keep_their_exact_pin_upgrade_path(string $version): void
    {
        file_put_contents($this->root.'/storage/app/installed', $version);
        $this->prepare(['board' => '1.0.10'], ['board' => '1.0.26']);
        $this->align('--apply');
        self::assertJsonStringEqualsJsonFile(
            $this->root.'/storage/app/composer.plugins.json',
            '{"require":{"xpressengine-plugin/board":"1.0.26"},"replace":{}}',
        );
    }

    public function test_existing_backup_prevents_overwriting_the_manifest(): void
    {
        $this->prepare(['board' => '1.0.21'], ['board' => '1.0.26']);
        $file = $this->root.'/storage/app/composer.plugins.json';
        $original = file_get_contents($file);
        file_put_contents($file.'.before-3.2.7', 'first backup');
        $process = new Process([PHP_BINARY, 'tools/align-release-plugins.php', '--apply'], $this->root);
        self::assertNotSame(0, $process->run());
        self::assertSame('first backup', file_get_contents($file.'.before-3.2.7'));
        self::assertSame($original, file_get_contents($file));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/xe-align-'.bin2hex(random_bytes(8));
        mkdir($this->root.'/storage/app', 0700, true);
        mkdir($this->root.'/tools');
        copy(dirname(__DIR__, 3).'/tools/align-release-plugins.php', $this->root.'/tools/align-release-plugins.php');
        file_put_contents($this->root.'/storage/app/installed', '3.2.6');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
        parent::tearDown();
    }

    /**
     * @param array<string, string> $current
     * @param array<string, string> $target
     * @param array<string, string> $replace
     * @param list<string> $paths
     */
    private function prepare(array $current, array $target, array $replace = [], array $paths = []): void
    {
        $require = [];

        foreach ($current as $id => $version) {
            $require['xpressengine-plugin/'.$id] = $version;
        }
        $packages = [];

        foreach ($target as $id => $version) {
            $packages[] = [
                'name' => 'xpressengine-plugin/'.$id,
                'version' => $version,
                'dist' => ['type' => in_array($id, $paths, true) ? 'path' : 'zip'],
            ];
        }
        file_put_contents(
            $this->root.'/storage/app/composer.plugins.json',
            json_encode(['require' => $require, 'replace' => (object) $replace], JSON_THROW_ON_ERROR),
        );
        file_put_contents($this->root.'/composer.lock', json_encode(['packages' => $packages], JSON_THROW_ON_ERROR));
    }

    private function align(string ...$options): string
    {
        return (new Process([PHP_BINARY, 'tools/align-release-plugins.php', ...$options], $this->root))->mustRun()->getOutput();
    }
}
