<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Migrations\EditorMigration;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\User\Rating;

final class EditorMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_missing_board_grants_inherit_their_site_policy(): void
    {
        $site = (string) Str::uuid();
        $permissions = app(PermissionHandler::class);
        $permissions->register('editor', (new Grant)->set('download', ['rating' => Rating::MANAGER]), $site);
        $ids = [];

        foreach (['board', 'board', 'page'] as $module) {
            $id = $ids[] = (string) Str::uuid();
            DB::table('instance_route')->insert([
                'site_key' => $site, 'instance_id' => $id, 'menu_id' => $site,
                'url' => $id, 'module' => "module/{$module}@{$module}",
            ]);
        }
        $permissions->register('editor.'.$ids[1], (new Grant)->set('download', ['rating' => Rating::SUPER]), $site);

        $migration = new EditorMigration;
        self::assertFalse($migration->checkUpdated());
        $migration->update();
        self::assertTrue($migration->checkUpdated());
        $migration->update();

        $inherited = $permissions->get('editor.'.$ids[0], $site);
        self::assertSame(Rating::MANAGER, $inherited['download']['rating']);
        self::assertNull($inherited->pure('download'));
        self::assertSame(Rating::SUPER, $permissions->get('editor.'.$ids[1], $site)['download']['rating']);
        self::assertNull($permissions->get('editor.'.$ids[2], $site));
        self::assertNull($permissions->get('editor.'.$ids[0], 'default'));
    }
}
