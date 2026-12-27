<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Config\ConfigEntity;

final class OptimizeStorageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_together_images_fall_back_without_overwriting_saved_settings(): void
    {
        $config = new ConfigEntity(['vars' => json_encode([
            'headerImage' => ['id' => (string) Str::uuid()],
            'logoType' => 'image',
            'logoImage' => ['id' => (string) Str::uuid()],
        ], JSON_THROW_ON_ERROR)]);
        $view = view()->file(__FILE__, ['config' => $config]);
        event('composing: together.Components.Theme.views.frame', [$view]);

        $rendered = $view->getData()['config'];
        $this->assertNull($rendered->get('headerImage.id'));
        $this->assertSame('text', $rendered->get('logoType'));
        $this->assertSame('image', $config->get('logoType'));
        $this->assertNotNull($config->get('headerImage.id'));
    }

    public function test_cleanup_preserves_theme_files_and_their_originals_but_removes_orphans(): void
    {
        // Keep the installed site's files out of this destructive command.
        DB::table('files')->where('use_count', 0)->update(['use_count' => 1]);
        $settings = [];
        $ids = [];

        for ($i = 0; $i < 24; $i++) {
            $id = $ids[] = (string) Str::orderedUuid();
            DB::table('files')->insert([
                'id' => $id, 'disk' => 'local', 'path' => 'tests/'.$id,
                'filename' => 'image.png', 'clientname' => 'image.png', 'mime' => 'image/png', 'size' => 1,
                'origin_id' => $i === 22 ? $ids[21] : null,
            ]);

            if ($i !== 21 && $i !== 23) {
                $settings['images'][] = ['id' => $id];
            }
        }
        DB::table('config')->insert([
            'name' => 'theme.settings.theme/test@cleanup.0',
            'vars' => json_encode($settings, JSON_THROW_ON_ERROR),
        ]);

        $this->artisan('storage:optimize')->assertSuccessful();
        $this->assertDatabaseMissing('files', ['id' => array_pop($ids)]);
        $this->assertEqualsCanonicalizing($ids, DB::table('files')->whereIn('id', $ids)->pluck('id')->all());
    }
}
