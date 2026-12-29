<?php

/**
 * Class PluginAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Operator;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;

/**
 * Class PluginAuthorizationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    private string $storage;

    private string $directory;

    #[DataProvider('untrustedPermissions')]
    public function test_untrusted_mutations_change_nothing(
        string $state,
        bool $member,
    ): void {
        $permissions = app(PermissionHandler::class);
        $grant = match ($state) {
            'empty' => new Grant,
            'undefined' => (new Grant)->set('visible', Grant::RATING_TYPE, Rating::GUEST),
            'explicit-empty' => new Grant([
                'access' => [],
            ]),
            'except' => (new Grant)->set(
                'access',
                [
                    'rating' => Rating::GUEST,
                    'except' => [
                        'member',
                    ],
                ],
            ),
            default => null,
        };

        if ($grant !== null) {
            $permissions->register('settings.plugin', $grant);
        } elseif ($state === 'other-site') {
            $permissions->register(
                'settings.plugin',
                (new Grant)->set(
                    'access',
                    Grant::RATING_TYPE,
                    Rating::USER,
                ),
                'another-site',
            );
        }

        if ($member) {
            $this->loginAs('member');
        }

        $configuration = app(ConfigManager::class)
            ->get('plugin')
            ->getPureAll();

        $before = $permissions->get('settings.plugin')?->getAttributes();

        foreach ([
            'upload',
            'activate',
            'deactivate',
            'destroy',
        ] as $action) {
            $data = $action === 'upload'
                ? ['plugin' => UploadedFile::fake()->create(
                    'unauthorized.zip',
                    1,
                    'application/zip',
                )]
                : [
                    'pluginId' => [
                        'authorization-fixture',
                    ],
                    'force' => true,
                ];

            $name = $action === 'destroy'
                ? 'settings.plugins.manage.destroy'
                : 'settings.plugins.manage.'.$action.'.store';

            $this->post(
                route(
                    $name,
                    [],
                    false,
                ),
                $data,
                ['Accept' => 'application/json'],
            )->assertStatus(401);

            $this->assertSame(
                $configuration,
                app(ConfigManager::class)->get('plugin')->getPureAll(),
            );
            $this->assertSame(
                $before,
                $permissions
                    ->get('settings.plugin')
                    ?->getAttributes(),
            );
            $this->assertSame(
                'installed plugin files must not change',
                file_get_contents(plugins_path('sentinel.txt')),
            );
            $this->assertSame(['sentinel.txt'], array_values(array_diff(
                scandir(plugins_path()),
                [
                    '.',
                    '..',
                ],
            )));
            $this->assertSame([], array_values(array_diff(
                scandir($this->directory.'/privates'),
                [
                    '.',
                    '..',
                ],
            )));
            $this->assertSame([], array_values(array_diff(
                scandir($this->directory.'/app/plugin'),
                [
                    '.',
                    '..',
                ],
            )));
            $this->assertFileDoesNotExist($this->directory.'/operations.json');
            $this->assertFileDoesNotExist($this->directory.'/plugins.php');
        }
    }

    public function test_legacy_store_requires_plugin_permission(): void
    {
        $provider = $this->mock(PluginProvider::class);
        $provider->shouldNotReceive('search');
        $provider->shouldNotReceive('purchased');
        $provider->shouldNotReceive('findAll');

        foreach ([
            [
                'GET',
                'settings.plugins',
            ],
            [
                'GET',
                'settings.plugins.installed',
            ],
            [
                'GET',
                'settings.plugins.install.index',
            ],
            [
                'GET',
                'settings.plugins.install.items',
            ],
            [
                'POST',
                'settings.plugins.install',
            ],
        ] as [$method, $route]) {
            $this->json(
                $method,
                route($route, [], false),
                [
                    'pluginId' => [
                        'unauthorized',
                    ],
                ],
            )
                ->assertStatus(401);
        }

        $this->assertFileDoesNotExist($this->directory.'/operations.json');
    }

    public static function untrustedPermissions(): iterable
    {
        foreach ([
            'missing',
            'empty',
            'undefined',
            'explicit-empty',
            'except',
            'other-site',
        ] as $state) {
            yield $state.' / guest' => [
                $state,
                false,
            ];

            yield $state.' / member' => [
                $state,
                true,
            ];
        }
    }

    public function test_permission_settings_exclude_plugin_control(): void
    {
        $permissions = app(PermissionHandler::class);

        $this->assertNull($permissions->get('settings.plugin'));

        $this->loginAs('member');

        $url = route('settings.plugins.manage.activate.store', [], false);

        $this->postJson(
            $url,
            [
                'pluginId' => [
                    'authorization-fixture',
                ],
            ],
        )->assertStatus(401);

        $this->loginAs('admin');

        $this->get(route('settings.setting.permissions', [], false))
            ->assertOk();

        $this->assertNotNull($permissions->get('settings.plugin'));
        $this->assertNull($permissions->get('settings.plugin')->pure('access'));

        $this->loginAs('member');

        $this->postJson(
            $url,
            [
                'pluginId' => [
                    'authorization-fixture',
                ],
            ],
        )->assertStatus(401);

        app('auth')->forgetGuards();

        $this->postJson(
            $url,
            [
                'pluginId' => [
                    'authorization-fixture',
                ],
            ],
        )->assertStatus(401);

        $this->assertFileDoesNotExist($this->directory.'/operations.json');
        $this->assertFileDoesNotExist($this->directory.'/plugins.php');
    }

    #[DataProvider('authorizedPermissions')]
    public function test_admins_and_delegates_reach_validation(
        string $state,
        string $actor,
    ): void {
        $permissions = app(PermissionHandler::class);

        if ($state === 'empty') {
            $permissions->register('settings.plugin', new Grant);
        } elseif ($state === 'allow') {
            $permissions->register('settings.plugin', (new Grant)->set(
                'access',
                Grant::USER_TYPE,
                ['member'],
            ));
        } elseif ($state === 'inherit') {
            $permissions->register('settings', (new Grant)->set(
                'access',
                Grant::USER_TYPE,
                ['member'],
            ));

            $permissions->register('settings.plugin', new Grant);
        }

        $this->loginAs($actor);

        $configuration = app(ConfigManager::class)
            ->get('plugin')
            ->getPureAll();

        $actions = ['deactivate', 'destroy'];

        if ($actor === 'admin') {
            $actions[] = 'activate';

            $this->postJson(route('settings.plugins.manage.upload.store', [], false), [])
                ->assertRedirect();

            $this->postJson(route('settings.plugins.install', [], false), [])
                ->assertStatus(422);
        } else {
            $this->mock(PluginProvider::class)->shouldNotReceive('findAll');

            $this->getJson(route('settings.plugins.manage.upload', [], false))
                ->assertStatus(401);

            $this->postJson(
                route('settings.plugins.manage.upload.store', [], false),
                [
                    'plugin' => UploadedFile::fake()->create('plugin.zip'),
                ],
            )->assertStatus(401);

            foreach ([
                'install',
                'manage.update',
                'manage.activate.store',
            ] as $action) {
                $this->postJson(
                    route('settings.plugins.'.$action, [], false),
                    [
                        'pluginId' => [
                            'authorization-fixture',
                        ],
                    ],
                )->assertStatus(401);
            }

            foreach (['activate', 'update', 'renew'] as $action) {
                $this->putJson(
                    route(
                        'settings.plugins.'.$action,
                        ['pluginId' => 'authorization-fixture'],
                        false,
                    ),
                )
                    ->assertStatus(
                        401,
                    );
            }

            $this->assertSame(['.', '..'], scandir($this->directory.'/privates'));
        }

        foreach ($actions as $action) {
            $name = $action === 'destroy'
                ? 'settings.plugins.manage.destroy'
                : 'settings.plugins.manage.'.$action.'.store';

            $this->postJson(route($name, [], false), [])
                ->assertStatus(422);

            $this->postJson(
                route(
                    $name,
                    [],
                    false,
                ),
                [
                    'pluginId' => [
                        'unknown-plugin',
                    ],
                ],
            )->assertStatus(422);
        }

        $this->assertSame(
            $configuration,
            app(ConfigManager::class)->get('plugin')->getPureAll(),
        );

        $this->assertFileDoesNotExist($this->directory.'/operations.json');
        $this->assertSame(
            'installed plugin files must not change',
            file_get_contents(plugins_path('sentinel.txt')),
        );
    }

    public function test_disabling_uploads_keeps_store_access(): void
    {
        $this->loginAs('admin');

        config(['xe.plugin.web_upload_enabled' => false]);

        $this->getJson(route('settings.plugins.manage.upload', [], false))
            ->assertStatus(401);

        $this->postJson(
            route('settings.plugins.manage.upload.store', [], false),
            [
                'plugin' => UploadedFile::fake()->create('plugin.zip'),
            ],
        )->assertStatus(401);

        $this->postJson(route('settings.plugins.install', [], false), [])
            ->assertStatus(422);

        $this->assertFileDoesNotExist($this->directory.'/operations.json');
    }

    public static function authorizedPermissions(): iterable
    {
        yield 'administrator before permission settings' => [
            'missing',
            'admin',
        ];

        yield 'administrator after empty registration' => [
            'empty',
            'admin',
        ];

        yield 'explicit member delegate' => [
            'allow',
            'member',
        ];

        yield 'inherited member delegate' => [
            'inherit',
            'member',
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = $this->app->storagePath();
        $this->directory = sys_get_temp_dir().'/xe-plugin-authorization-'.bin2hex(random_bytes(8));

        foreach ([
            'plugins',
            'privates',
            'app/plugin',
            'logs',
        ] as $path) {
            mkdir($this->directory.'/'.$path, 0700, true);
        }

        $this->app->useStoragePath($this->directory);
        $this->app->instance('path.plugins', $this->directory.'/plugins');
        $this->app->instance('path.privates', $this->directory.'/privates');

        $scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            plugins_path(),
            base_path(),
        );

        $handler = new PluginHandler(
            new PluginRepository(app('files'), $scanner, $this->directory.'/plugins.php'),
            app(PluginProvider::class),
            app('view'),
            app(PluginRegister::class),
            $this->app,
        );

        $handler->setConfig(app(ConfigManager::class));
        $this->app->instance(PluginHandler::class, $handler);
        $this->app->instance(
            Operator::class,
            new Operator($this->directory.'/operations.json'),
        );

        app(PermissionHandler::class)->register('settings', new Grant);
        app(PermissionHandler::class)->destroy('settings.plugin');

        file_put_contents(
            plugins_path('sentinel.txt'),
            'installed plugin files must not change',
        );
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->storage);

        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function loginAs(string $actor): void
    {
        $user = new User;
        $user->status = User::STATUS_ACTIVATED;
        $user->id = $actor;
        $user->rating = $actor === 'admin' ? Rating::SUPER : Rating::USER;
        $this->actingAs($user);
    }
}
