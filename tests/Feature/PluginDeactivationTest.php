<?php

namespace Tests\Feature;

use App\Console\Commands\Plugin\PluginDeactivate;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\PluginSandboxTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\Dependencies\PluginDeactivator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

final class PluginDeactivationTest extends PluginSandboxTestCase
{
    #[TestWith([
        [
            'comment',
            'theme',
            'board',
            'poll',
            'board',
            'disabled',
        ],
    ])]
    #[TestWith([
        [
            'disabled',
            'poll',
            'board',
            'comment',
            'theme',
        ],
    ])]
    public function test_preview_and_cli_order_active_dependencies(array $ids): void
    {
        $this->installPlugins(
            [
                'comment' => [],
                'board' => [
                    'comment',
                ],
                'poll' => [
                    'comment',
                ],
                'theme' => [
                    'board',
                    'poll',
                ],
                'disabled' => [
                    'theme',
                ],
            ],
            inactive: ['disabled'],
        );

        $preview = (new PluginDeactivator($this->handler))->preflight($ids);

        self::assertTrue($preview->succeeded(), $preview->error ?? '');
        self::assertSame(['theme', 'board', 'poll', 'comment'], $preview->pending);
        self::assertSame(['disabled'], $preview->skipped);
        self::assertFileDoesNotExist(storage_path('attempts'));

        $output = $this->runCommand($ids, 0);

        self::assertStringContainsString(
            'Deactivation completed: theme, board, poll, comment',
            $output,
        );
        self::assertStringContainsString('Skipped (already deactivated): disabled', $output);
        self::assertSame(
            $preview->pending,
            file(storage_path('attempts'), FILE_IGNORE_NEW_LINES),
        );
        self::assertFalse($this->handler->isActivated('comment'));
    }

    public function test_reports_all_blockers_before_starting(): void
    {
        $this->installPlugins([
            'comment' => [],
            'board' => [
                'comment',
            ],
            'gallery' => [
                'comment',
            ],
            'theme' => [
                'board',
            ],
        ]);

        $output = $this->runCommand(['board', 'comment'], 1);

        self::assertStringContainsString('gallery', $output);
        self::assertStringContainsString('theme', $output);
        self::assertFileDoesNotExist(storage_path('attempts'));
        self::assertTrue($this->handler->isActivated('board'));
        self::assertTrue($this->handler->isActivated('gallery'));
    }

    #[TestWith([
        [
            'available',
            'missing',
        ],
        'Plugin not found: missing',
    ])]
    #[TestWith([
        [
            'available',
            'left',
            'right',
        ],
        'dependency cycle',
    ])]
    #[TestWith([
        [
            'available',
            'self',
        ],
        'dependency cycle',
    ])]
    public function test_invalid_selection_starts_no_plugins(array $ids, string $reason): void
    {
        $this->installPlugins([
            'available' => [],
            'left' => [
                'right',
            ],
            'right' => [
                'left',
            ],
            'self' => [
                'self',
            ],
        ]);

        self::assertStringContainsString($reason, $this->runCommand($ids, 1));
        self::assertFileDoesNotExist(storage_path('attempts'));
        self::assertTrue($this->handler->isActivated('available'));
    }

    public function test_self_cycle_survives_dependent_sorting(): void
    {
        $this->installPlugins([
            'consumer' => [
                'self',
            ],
            'self' => [
                'self',
            ],
        ]);

        self::assertStringContainsString(
            'dependency cycle',
            $this->runCommand(['consumer', 'self'], 1),
        );

        self::assertFileDoesNotExist(storage_path('attempts'));
    }

    #[TestWith([
        [
            'comments',
            'board',
        ],
    ])]
    #[TestWith([
        [
            'board',
            'comments',
        ],
    ])]
    public function test_admin_forms_follow_dependency_order(array $ids): void
    {
        $this->installPlugins(
            [
                'comments' => [],
                'board' => [
                    'comments',
                ],
            ],
        );

        $this->app->instance(PluginHandler::class, $this->handler);
        $this->withoutMiddleware();

        $html = $this->getJson(
            route(
                'settings.plugins.manage.deactivate',
                [
                    'pluginId' => implode(',', $ids),
                ],
                false,
            ),
        )
            ->assertOk()
            ->json('result');

        self::assertMatchesRegularExpression('/value="board".*value="comments"/s', $html);
        self::assertFileDoesNotExist(storage_path('attempts'));

        $this->post(
            route('settings.plugins.manage.deactivate.store', [], false),
            [
                'pluginId' => $ids,
            ],
        )
            ->assertRedirect()
            ->assertSessionHas('alert.type', 'success');

        self::assertSame(
            ['board', 'comments'],
            file(storage_path('attempts'), FILE_IGNORE_NEW_LINES),
        );
    }

    public function test_submit_rechecks_confirmed_selection(): void
    {
        $this->installPlugins([
            'comments' => [],
            'board' => [
                'comments',
            ],
            'gallery' => [
                'comments',
            ],
        ]);

        $this->app->instance(PluginHandler::class, $this->handler);
        $this->withoutMiddleware();

        $this->getJson(
            route(
                'settings.plugins.manage.deactivate',
                [
                    'pluginId' => 'board,gallery,comments',
                ],
                false,
            ),
        )
            ->assertOk()
            ->assertSee('gallery');

        $this->postJson(
            route('settings.plugins.manage.deactivate.store', [], false),
            [
                'pluginId' => [
                    'board',
                    'comments',
                ],
            ],
        )
            ->assertForbidden()
            ->assertSee('gallery');

        self::assertFileDoesNotExist(
            storage_path('attempts'),
        );
    }

    public function test_admin_shows_each_plugin_status_on_failure(): void
    {
        $this->installPlugins([
            'comments' => [],
            'board' => [
                'comments',
            ],
            'theme' => [
                'board',
            ],
        ]);

        touch(plugins_path('board/fail'));

        $this->app->instance(PluginHandler::class, $this->handler);
        $this->withoutMiddleware();

        xe_trans()->setLocales(['en']);

        $this->postJson(
            route('settings.plugins.manage.deactivate.store', [], false),
            [
                'pluginId' => [
                    'board',
                    'comments',
                    'theme',
                ],
            ],
        )
            ->assertStatus(422)
            ->assertSee('Deactivation completed: theme')
            ->assertSee('Deactivation failed: board')
            ->assertSee('Not run: comments')
            ->assertDontSee('internal hook details');

        self::assertSame(
            ['theme', 'board'],
            file(storage_path('attempts'), FILE_IGNORE_NEW_LINES),
        );
    }

    public function test_inactive_nodes_preserve_transitive_order(): void
    {
        $this->installPlugins(
            [
                'base' => [],
                'bridge' => [
                    'base',
                ],
                'theme' => [
                    'bridge',
                ],
            ],
            inactive: ['bridge'],
        );

        $deactivator = new PluginDeactivator($this->handler);

        $result = $deactivator->deactivate(['base', 'bridge', 'theme']);

        self::assertSame(['theme', 'base'], $result->completed);
        self::assertSame(['bridge'], $result->skipped);
        self::assertSame(
            ['theme', 'base'],
            file(storage_path('attempts'), FILE_IGNORE_NEW_LINES),
        );
    }

    public function test_inactive_selection_shows_localized_success(): void
    {
        $this->installPlugins(
            [
                'board' => [],
            ],
            inactive: ['board'],
        );

        xe_trans()->setLocales(['ko']);
        xe_trans()->save('xe::pluginDeactivationSkipped', 'ko', '이미 꺼진 플러그인');

        $result = (new PluginDeactivator($this->handler))->deactivate(['board', 'board']);

        self::assertTrue($result->succeeded());
        self::assertSame('이미 꺼진 플러그인: board', $result->message());
        self::assertFileDoesNotExist(storage_path('attempts'));
    }

    public function test_hook_failure_stops_and_reports_progress(): void
    {
        $this->installPlugins([
            'comment' => [],
            'board' => [
                'comment',
            ],
            'theme' => [
                'board',
            ],
        ]);

        touch(plugins_path('board/fail'));

        $output = $this->runCommand(
            ['comment', 'theme', 'board'],
            1,
        );

        self::assertStringContainsString('Deactivation completed: theme', $output);
        self::assertStringContainsString('Deactivation failed: board', $output);
        self::assertStringContainsString('Not run: comment', $output);
        self::assertStringNotContainsString('internal hook details', $output);
        self::assertSame(
            ['theme', 'board'],
            file(storage_path('attempts'), FILE_IGNORE_NEW_LINES),
        );
        self::assertFalse($this->handler->isActivated('theme'));
        self::assertTrue($this->handler->isActivated('board'));
        self::assertTrue($this->handler->isActivated('comment'));
    }

    private function runCommand(array $ids, int $expectedCode): string
    {
        xe_trans()->setLocales(['en']);

        $command = new PluginDeactivate(
            $this->operator,
            $this->handler,
            app(PluginProvider::class),
        );

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        $exitCode = $tester->execute(['plugin' => $ids]);
        $output = $tester->getDisplay();

        self::assertSame(
            $expectedCode,
            $exitCode,
            $output,
        );

        return $output;
    }

    private function installPlugins(array $dependencies, array $inactive = []): void
    {
        $statuses = [];

        foreach ($dependencies as $id => $requires) {
            $statuses[$id] = [
                'status' => in_array($id, $inactive, true)
                    ? PluginHandler::STATUS_DEACTIVATED
                    : PluginHandler::STATUS_ACTIVATED,
                'version' => '1.0',
            ];

            $path = plugins_path($id);
            mkdir($path);

            $packages = array_map(
                static fn (string $name) => 'xpressengine-plugin/'.$name,
                $requires,
            );

            $manifest = [
                'name' => 'xpressengine-plugin/'.$id,
                'version' => '1.0',
                'require' => array_fill_keys($packages, '*'),
            ];

            file_put_contents(
                $path.'/composer.json',
                json_encode($manifest, JSON_THROW_ON_ERROR),
            );

            $class = 'DeactivationFixture'.bin2hex(random_bytes(8));

            file_put_contents(
                $path.'/plugin.php',
                <<<PHP
                <?php
                class {$class} extends \\Xpressengine\\Plugin\\AbstractPlugin
                {
                    public function boot() {}
                    public function deactivate(\$installedVersion = null)
                    {
                        file_put_contents(storage_path('attempts'), self::getId().PHP_EOL, FILE_APPEND);
                        if (is_file(__DIR__.'/fail')) {
                            throw new \\Error('internal hook details', 17);
                        }
                    }
                }
                PHP
            );
        }

        app(ConfigManager::class)->setVal('plugin.list', $statuses);
    }
}
