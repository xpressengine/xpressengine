<?php

/**
 * Class WidgetBoxAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Presenters\BootstrapPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetBoxAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('permissionsAndActors')]
    public function test_management_routes_require_target_grant(string $state, string $actor): void
    {
        $permissions = app(PermissionHandler::class);
        $permissions->register('widgetbox', new Grant);

        $id = (string) Str::uuid();
        $box = app(WidgetBoxHandler::class)->create([
            'id' => $id,
            'content' => [
                [
                    'cols' => [],
                    'options' => [
                        'attributes' => [
                            'id' => 'private-layout',
                        ],
                    ],
                ],
            ],
            'options' => [
                'presenter' => XEUIPresenter::class,
                'private' => 'private-widget-options',
            ],
        ]);

        $name = 'widgetbox.'.$id;
        $grant = match ($state) {
            'empty' => new Grant,
            'undefined' => (new Grant)->set('visible', Grant::RATING_TYPE, Rating::GUEST),
            'explicit-empty' => new Grant([
                'edit' => [],
            ]),
            'deny' => (new Grant)->set(
                'edit',
                [
                    'user' => [
                        'editor',
                        'admin',
                    ],
                    'except' => [
                        'editor',
                        'admin',
                    ],
                ],
            ),
            'allow' => (new Grant)->set(
                'edit',
                Grant::USER_TYPE,
                [
                    'editor',
                    'admin',
                ],
            ),
            'guest-allow' => (new Grant)->set('edit', Grant::RATING_TYPE, Rating::GUEST),
            default => null,
        };

        if ($state === 'missing') {
            $permissions->destroy($name);
        } elseif ($grant !== null) {
            $permissions->register($name, $grant);
        }

        if ($actor !== 'guest') {
            $user = new User;
            $user->status = User::STATUS_ACTIVATED;
            $user->id = $actor;
            $user->rating = $actor === 'admin' ? Rating::SUPER : Rating::USER;
            $this->actingAs($user);
        }

        $canEdit = $actor !== 'guest' && (
            $state === 'guest-allow'
            || ($state === 'allow' && in_array(
                $actor,
                [
                    'editor',
                    'admin',
                ],
                true,
            ))
            || ($state === 'default' && $actor === 'admin')
        );

        $before = $permissions->get($name)?->getAttributes();
        $originalContent = $box->content;
        $originalOptions = $box->options;

        $payload = [
            'data' => json_encode([
                [
                    'cols' => [],
                    'options' => [
                        'attributes' => [
                            'id' => 'updated-layout',
                        ],
                    ],
                ],
            ]),
            'presenter' => BootstrapPresenter::class,
            'editRating' => Rating::SUPER,
            'editUser' => 'editor,admin',
        ];

        foreach ([
            [
                'GET',
                'widgetbox.edit',
                false,
            ],
            [
                'GET',
                'widgetbox.code',
                false,
            ],
            [
                'POST',
                'widgetbox.preview',
                false,
            ],
            [
                'POST',
                'widgetbox.permission',
                true,
            ],
            [
                'PUT',
                'widgetbox.update',
                false,
            ],
        ] as [$method, $route, $requiresAdmin]) {
            $allowed = $canEdit && (! $requiresAdmin || $actor === 'admin');
            $response = $this->json($method, route($route, ['id' => $id], false), $payload);

            $response->assertStatus($allowed ? 200 : 401);

            if (! $allowed) {
                $response->assertDontSee('private-widget-options')
                    ->assertDontSee('private-layout');
            }

            if ($requiresAdmin && ! $allowed) {
                $this->assertSame($before, $permissions->get($name)?->getAttributes());
                $this->assertSame($originalContent, $box->fresh()->content);
                $this->assertSame($originalOptions, $box->fresh()->options);
            }
        }

        $box->refresh();

        if ($canEdit) {
            $this->assertSame(BootstrapPresenter::class, $box->getPresenter());
            $this->assertSame(
                'updated-layout',
                $box->content[0]['options']['attributes']['id'],
            );
        } else {
            $this->assertSame($originalContent, $box->content);
            $this->assertSame($originalOptions, $box->options);
            $this->assertSame($before, $permissions->get($name)?->getAttributes());
        }
    }

    public function test_preview_and_update_require_known_presenters(): void
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = 'editor';
        $user->rating = Rating::USER;
        $this->actingAs($user);

        $id = (string) Str::uuid();
        app(WidgetBoxHandler::class)->create(['id' => $id]);
        app(PermissionHandler::class)->register(
            'widgetbox.'.$id,
            (new Grant)->set('edit', Grant::USER_TYPE, ['editor']),
        );

        $payload = [
            'data' => '[]',
            'presenter' => stdClass::class,
        ];

        $this->postJson(route('widgetbox.preview', ['id' => $id], false), $payload)
            ->assertStatus(401);

        $this->putJson(route('widgetbox.update', ['id' => $id], false), $payload)
            ->assertStatus(401);
    }

    public static function permissionsAndActors(): iterable
    {
        foreach ([
            'default',
            'missing',
            'empty',
            'undefined',
            'explicit-empty',
            'deny',
            'allow',
            'guest-allow',
        ] as $state) {
            foreach ([
                'guest',
                'member',
                'editor',
                'admin',
            ] as $actor) {
                yield $state.' / '.$actor => [
                    $state,
                    $actor,
                ];
            }
        }
    }

    public function test_rejects_cross_widget_and_cross_site_grants(): void
    {
        $permissions = app(PermissionHandler::class);
        $permissions->register('widgetbox', new Grant);

        $id = (string) Str::uuid();
        $box = app(WidgetBoxHandler::class)->create(['id' => $id]);

        $permissions->destroy('widgetbox.'.$id);

        $grant = (new Grant)->set('edit', Grant::USER_TYPE, ['editor']);
        $permissions->register('widgetbox.other-'.$id, $grant);
        $permissions->register('widgetbox.'.$id, $grant, 'other-'.$id);

        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = 'editor';
        $user->rating = Rating::USER;
        $this->actingAs($user);

        $before = $box->getAttributes();

        foreach ([
            [
                'GET',
                'widgetbox.edit',
            ],
            [
                'GET',
                'widgetbox.code',
            ],
            [
                'POST',
                'widgetbox.preview',
            ],
            [
                'POST',
                'widgetbox.permission',
            ],
            [
                'PUT',
                'widgetbox.update',
            ],
        ] as [$method, $route]) {
            $this->json(
                $method,
                route($route, ['id' => $id], false),
                [
                    'data' => '[]',
                    'presenter' => BootstrapPresenter::class,
                    'editRating' => Rating::USER,
                ],
            )->assertStatus(401);
        }

        $this->assertNull($permissions->get('widgetbox.'.$id));

        $this->assertEquals($before, $box->fresh()->getAttributes());
        $this->assertSame(
            ['editor'],
            $permissions->get('widgetbox.'.$id, 'other-'.$id)->pure('edit')['user'],
        );
    }

    public function test_editor_loads_the_authorized_widget_box(): void
    {
        $id = (string) Str::uuid();
        app(WidgetBoxHandler::class)->create([
            'id' => $id,
            'content' => [],
        ]);

        $editor = new User;
        $editor->status = User::STATUS_ACTIVATED;
        $editor->id = 'editor';
        $editor->rating = Rating::USER;
        $this->actingAs($editor);

        app(PermissionHandler::class)->register(
            'widgetbox.'.$id,
            (new Grant)->set('edit', Grant::USER_TYPE, [$editor->id]),
        );

        $response = $this->get(route('widgetbox.edit', ['id' => $id], false))
            ->assertOk()
            ->assertSeeText(xe_trans('xe::widgetManagement'));

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);

        $script = (new DOMXPath($document))->query('//script[contains(., "WidgetBox.init")]')->item(0);
        self::assertNotNull($script);

        $process = new Process([
            'node',
            '-e',
            <<<'JS'
            const source = require('node:fs').readFileSync(0, 'utf8');
            const page = {
                WidgetBox: { init(options) { process.stdout.write(JSON.stringify(options)); } },
                document: { getElementById() { return { addEventListener() {} }; } },
            };
            require('node:vm').runInNewContext(source, page, { timeout: 1000 });
            JS,
        ]);

        $process->setInput($script->textContent);
        $process->setTimeout(5);
        $process->mustRun();

        $options = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($id, $options['widgetboxId']);
        self::assertSame(route('widgetbox.code', ['id' => $id]), $options['loadUrl']);
    }

    public function test_inherited_edit_excludes_delegation(): void
    {
        $permissions = app(PermissionHandler::class);
        $permissions->register(
            'widgetbox',
            (new Grant)->set('edit', Grant::USER_TYPE, ['editor']),
        );

        $id = (string) Str::uuid();
        $box = app(WidgetBoxHandler::class)->create([
            'id' => $id,
            'content' => [
                [
                    'cols' => [],
                    'options' => [
                        'attributes' => [
                            'id' => 'public-widget-layout',
                        ],
                    ],
                ],
            ],
        ]);

        $permissions->register('widgetbox.'.$id, new Grant);

        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = 'editor';
        $user->rating = Rating::USER;
        $this->actingAs($user);

        $this->getJson(route('widgetbox.code', ['id' => $id], false))
            ->assertOk();

        $this->postJson(
            route('widgetbox.permission', ['id' => $id], false),
            [
                'editRating' => Rating::GUEST,
            ],
        )->assertStatus(401);

        $this->assertNull($permissions->get('widgetbox.'.$id)->pure('edit'));
        $this->assertSame(['editor'], $permissions->get('widgetbox')->pure('edit')['user']);

        $this->putJson(
            route('widgetbox.update', ['id' => $id], false),
            [
                'data' => json_encode($box->content),
                'presenter' => XEUIPresenter::class,
            ],
        )->assertOk();

        app('auth')->forgetGuards();

        $permissions->destroy('widgetbox.'.$id);

        $html = (string) uio('xpressengine@widgetbox', ['id' => $id]);

        $this->assertStringContainsString('public-widget-layout', $html);
        $this->assertStringNotContainsString('class="widget-control__btn"', $html);
    }
}
