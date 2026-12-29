<?php

/**
 * Class WidgetBoxTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WidgetBoxHistoryController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;
use XePresenter;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Models\User;
use Xpressengine\Widget\Exceptions\IDNotFoundException;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetBoxTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxTest extends TestCase
{
    use DatabaseTransactions;

    public function test_partial_edits_keep_site_history_and_grants(): void
    {
        $handler = app(WidgetBoxHandler::class);
        $permission = app(PermissionHandler::class);
        $id = (string) Str::uuid();

        $sites = [
            new Site(['site_key' => 'a-'.$id]),
            new Site(['site_key' => 'b-'.$id]),
        ];

        $boxes = [];

        foreach ($sites as $i => $site) {
            app(SiteHandler::class)->setCurrentSite($site);

            $handler->create([
                'id' => $id,
                'content' => [
                    [
                        'cols' => [
                            $i,
                        ],
                    ],
                ],
            ]);

            $boxes[] = $handler->query()->findOrFail(
                $id,
                $i === 0 ? ['id', 'site_key'] : ['id', 'site_key', 'title'],
            );
        }

        foreach (['update', 'delete'] as $operation) {
            try {
                $handler->$operation($boxes[0]);

                $this->fail('A model loaded on another site was accepted for '.$operation);
            } catch (IDNotFoundException) {
                $this->assertSame(
                    [
                        [
                            'cols' => [
                                0,
                            ],
                        ],
                    ],
                    $boxes[0]->fresh()->content,
                );
            }
        }

        foreach ($boxes as $i => $box) {
            app(SiteHandler::class)->setCurrentSite($sites[$i]);

            $this->assertSame($sites[$i]->site_key, $box->site_key);

            $handler->update(
                $box,
                [
                    'content' => [
                        [
                            'cols' => [
                                $i + 2,
                            ],
                        ],
                    ],
                ],
            );

            $this->assertSame(
                [
                    [
                        'cols' => [
                            $i + 2,
                        ],
                    ],
                ],
                $box->fresh()->content,
            );

            $this->assertSame(
                [
                    [
                        'cols' => [
                            $i,
                        ],
                    ],
                ],
                WidgetBoxHistory::whereWidgetbox($box)->sole()->content,
            );
        }

        $handler->delete($handler->query()->findOrFail($id, ['id', 'site_key']));

        $this->assertNull($boxes[1]->fresh());
        $this->assertNull($permission->get('widgetbox.'.$id, $sites[1]->site_key));
        $this->assertFalse(WidgetBoxHistory::whereWidgetbox($boxes[1])->exists());

        $this->assertSame(
            [
                [
                    'cols' => [
                        2,
                    ],
                ],
            ],
            $boxes[0]->refresh()->content,
        );

        $this->assertNotNull($permission->get('widgetbox.'.$id, $sites[0]->site_key));
        $this->assertTrue(WidgetBoxHistory::whereWidgetbox($boxes[0])->exists());
    }

    public function test_history_restores_config_not_widget_metadata(): void
    {
        $siteKey = 'history-'.Str::uuid();
        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => $siteKey]));

        $widget = [
            '@attributes' => [
                'id' => 'widget/missing@widget',
                'skin-id' => 'skin/missing@skin',
            ],
            'content' => '<strong>saved</strong>',
        ];

        $content = [
            [
                'cols' => [
                    [
                        'grid' => [
                            'md' => 12,
                        ],
                        'widgets' => [
                            $widget,
                        ],
                    ],
                ],
            ],
        ];

        $box = app(WidgetBoxHandler::class)->create([
            'id' => (string) Str::uuid(),
            'content' => $content,
        ]);

        app(WidgetBoxHandler::class)->update(
            $box,
            [
                'content' => [],
            ],
        );

        $history = WidgetBoxHistory::whereWidgetbox($box)->sole();

        Gate::shouldReceive('denies')
            ->twice()
            ->with(
                'update',
                Mockery::on(static fn ($model) => $model instanceof WidgetBox
                && $model->getKey() === $box->getKey() && $model->getSiteKey() === $siteKey),
            )
            ->andReturn(false);

        app(WidgetBoxHistoryController::class)->index(
            app(WidgetBoxHandler::class),
            $box->getKey(),
        );

        $summary = XePresenter::getData()[0];

        $this->assertSame($history->getKey(), $summary['id']);

        foreach (['widgetbox_id', 'site_key', 'content', 'options'] as $field) {
            $this->assertArrayNotHasKey($field, $summary);
        }

        app(WidgetBoxHistoryController::class)->code(
            app(WidgetBoxHandler::class),
            $history->getKey(),
        );

        $payload = XePresenter::getData();

        $restored = $payload['data'][0]['cols'][0]['widgets'][0];

        $this->assertSame($widget['content'], $restored['content']);
        $this->assertSame($widget['@attributes']['id'], $restored['@attributes']['id']);
        $this->assertSame('', $restored['widgetName']);
        $this->assertSame('', $restored['skinName']);
        $this->assertSame($history->getPresenter(), $payload['presenter']);
        $this->assertSame($history->getOptions(), $payload['options']);
    }

    public function test_zero_row_delete_keeps_grants_and_history(): void
    {
        $id = (string) Str::uuid();
        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => $id]));

        $handler = app(WidgetBoxHandler::class);
        $box = $handler->create(['id' => $id]);

        $handler->update(
            $box,
            [
                'content' => [
                    [
                        'cols' => [
                            1,
                        ],
                    ],
                ],
            ],
        );

        $stale = $handler->query()->findOrFail($id, ['id', 'site_key']);

        WidgetBox::where('site_key', $id)
            ->where('id', $id)
            ->delete();

        try {
            $handler->delete($stale);

            $this->fail('An already removed row cannot be deleted.');
        } catch (ModelNotFoundException $e) {
            $this->assertSame(WidgetBox::class, $e->getModel());
        }

        $this->assertNotNull(app(PermissionHandler::class)->get('widgetbox.'.$id));

        $this->assertSame(1, WidgetBoxHistory::whereWidgetbox($stale)->count());
    }

    public function test_news_requires_registered_widget_and_skin(): void
    {
        $registry = new RegisterContainer;
        $this->app->instance(PluginRegister::class, new PluginRegister($registry));

        $registry->set('widget/news_client@news', 'NewsWidget');

        $widgets = WidgetboxMigration::getDefaultDashboard()[1]['cols'][1]['widgets'];

        $this->assertSame(
            ['widget/xpressengine@boardTrend'],
            array_column(array_column($widgets, '@attributes'), 'id'),
        );

        $registry->set('widget/news_client@news/skin/news_client@default', 'NewsSkin');

        $widgets = WidgetboxMigration::getDefaultDashboard()[1]['cols'][1]['widgets'];

        $this->assertSame('widget/news_client@news', $widgets[1]['@attributes']['id']);
        $this->assertSame(
            'widget/news_client@news/skin/news_client@default',
            $widgets[1]['@attributes']['skin-id'],
        );
    }

    public function test_missing_template_prevents_cross_site_copy(): void
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = (string) Str::uuid();
        $this->actingAs($user);

        $handler = app(WidgetBoxHandler::class);

        $handler->create(
            [
                'id' => 'dashboard',
                'content' => [
                    [
                        'cols' => [
                            'private',
                        ],
                    ],
                ],
            ],
            'a-'.$user->id,
        );

        app(SiteHandler::class)->setCurrentSite(new Site(['site_key' => 'b-'.$user->id]));

        app(DashboardController::class)->index($handler);

        $personal = $handler->find('dashboard-'.$user->id);

        $this->assertSame(WidgetboxMigration::getDefaultDashboard(), $personal->content);
        $this->assertSame('b-'.$user->id, $personal->site_key);
    }

    public function test_missing_defaults_keep_grants_and_skip_recopy(): void
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = (string) Str::uuid();
        $this->actingAs($user);

        $site = new Site(['site_key' => (string) Str::uuid()]);
        app(SiteHandler::class)->setCurrentSite($site);

        $permission = app(PermissionHandler::class);
        $permission->register('widgetbox', new Grant);
        $permission->register('widgetbox.dashboard', (new Grant)->set(
            'edit',
            Grant::USER_TYPE,
            ['custom'],
        ));

        $migration = new WidgetboxMigration;
        $migration->init($site->site_key);

        $handler = app(WidgetBoxHandler::class);
        $content = [
            [
                'cols' => [
                    1,
                ],
            ],
        ];

        $handler->update('dashboard', ['content' => $content]);

        $migration->init($site->site_key);

        $this->assertSame(
            ['custom'],
            $permission->get('widgetbox.dashboard')->pure('edit')['user'],
        );
        $this->assertNotNull($handler->find('user-profile'));

        $controller = app(DashboardController::class);
        $controller->index($handler);

        $id = 'dashboard-'.$user->id;

        $this->assertSame($content, $handler->find($id)->content);
        $this->assertSame(
            [$user->id],
            $permission->get('widgetbox.'.$id)->pure('edit')['user'],
        );

        $handler->update(
            $id,
            [
                'content' => [],
            ],
        );

        $controller->index($handler);

        $this->assertSame([], $handler->find($id)->content);
        $this->assertSame($content, $handler->find('dashboard')->content);
    }
}
