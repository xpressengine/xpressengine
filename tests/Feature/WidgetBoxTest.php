<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Permission\Grant;
use Xpressengine\Site\Site;
use Xpressengine\User\Models\User;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;

class WidgetBoxTest extends TestCase
{
    use DatabaseTransactions;

    public function testPartialUpdatesAndDeletesUseTheOriginalSiteIncludingHistoryAndPermission(): void
    {
        $handler = app('xe.widgetbox');
        $permission = app('xe.permission');
        $id = (string) Str::uuid();

        $sites = [
            new Site(['site_key' => 'a-'.$id]),
            new Site(['site_key' => 'b-'.$id]),
        ];

        $boxes = [];

        foreach ($sites as $i => $site) {
            app('xe.site')->setCurrentSite($site);
            $handler->create([
                'id' => $id,
                'content' => [['cols' => [$i]]],
            ]);
            $boxes[] = $handler->find($id, $i ? ['title'] : ['id']);
        }

        foreach ($boxes as $i => $box) {
            $this->assertSame($sites[$i]->site_key, $box->site_key);
            $handler->update($box, ['content' => [['cols' => [$i + 2]]]]);
            $this->assertSame([['cols' => [$i + 2]]], $box->fresh()->content);
            $this->assertSame([['cols' => [$i]]], WidgetBoxHistory::whereWidgetbox($box)->sole()->content);
        }

        $handler->delete($handler->find($id, ['id']));
        $this->assertNull($boxes[1]->fresh());
        $this->assertNull($permission->get('widgetbox.'.$id, $sites[1]->site_key));
        $this->assertFalse(WidgetBoxHistory::whereWidgetbox($boxes[1])->exists());
        $this->assertSame([['cols' => [2]]], $boxes[0]->refresh()->content);
        $this->assertNotNull($permission->get('widgetbox.'.$id, $sites[0]->site_key));
        $this->assertTrue(WidgetBoxHistory::whereWidgetbox($boxes[0])->exists());
    }

    public function testZeroRowDeleteDoesNotDiscardPermissionOrHistory(): void
    {
        $id = (string) Str::uuid();
        app('xe.site')->setCurrentSite(new Site(['site_key' => $id]));
        $handler = app('xe.widgetbox');
        $handler->create(['id' => $id])->update(['content' => [['cols' => [1]]]]);
        $stale = $handler->find($id, ['id']);
        WidgetBox::where('site_key', $id)->where('id', $id)->delete();

        try {
            $handler->delete($stale);
            $this->fail('An already removed row cannot be deleted.');
        } catch (ModelNotFoundException $e) {
            $this->assertSame(WidgetBox::class, $e->getModel());
        }

        $this->assertNotNull(app('xe.permission')->get('widgetbox.'.$id));
        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($stale)->count());
    }

    public function testMissingTemplateDoesNotCopyAnotherSitesDashboard(): void
    {
        $user = new User;
        $user->id = (string) Str::uuid();
        $this->actingAs($user);
        $handler = app('xe.widgetbox');
        $handler->create([
            'id' => 'dashboard',
            'content' => [['cols' => ['private']]],
        ], 'a-'.$user->id);
        app('xe.site')->setCurrentSite(new Site(['site_key' => 'b-'.$user->id]));

        app(DashboardController::class)->index($handler);

        $personal = $handler->find('dashboard-'.$user->id);
        $this->assertSame(WidgetboxMigration::getDefaultDashboard(), $personal->content);
        $this->assertSame('b-'.$user->id, $personal->site_key);
    }

    public function testMissingDefaultsKeepCustomGrantsAndPersonalDashboardIsOnlyCopiedOnce(): void
    {
        $user = new User;
        $user->id = (string) Str::uuid();
        $this->actingAs($user);
        $site = new Site(['site_key' => (string) Str::uuid()]);
        app('xe.site')->setCurrentSite($site);
        $permission = app('xe.permission');
        $permission->register('widgetbox', new Grant);
        $permission->register('widgetbox.dashboard', (new Grant)->set('edit', Grant::USER_TYPE, ['custom']));
        $migration = new WidgetboxMigration;
        $migration->init($site->site_key);
        $handler = app('xe.widgetbox');
        $content = [['cols' => [1]]];
        $handler->update('dashboard', compact('content'));
        $migration->init($site->site_key);

        $this->assertSame(['custom'], $permission->get('widgetbox.dashboard')->pure('edit')['user']);
        $this->assertNotNull($handler->find('user-profile'));
        $controller = app(DashboardController::class);
        $controller->index($handler);
        $id = 'dashboard-'.$user->id;
        $this->assertSame($content, $handler->find($id)->content);
        $this->assertSame([$user->id], $permission->get('widgetbox.'.$id)->pure('edit')['user']);
        $handler->update($id, ['content' => []]);
        $controller->index($handler);
        $this->assertSame([], $handler->find($id)->content);
        $this->assertSame($content, $handler->find('dashboard')->content);
    }
}
