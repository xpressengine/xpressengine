<?php

namespace Tests\Feature;

use Tests\Support\PluginSandboxTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;

final class PluginDependencyTest extends PluginSandboxTestCase
{
    public function test_missing_dependency_blocks_activation(): void
    {
        $this->createPluginFixture('forum', ['xpressengine-plugin/missing_comments' => '^2']);

        $this->assertBlockedDialog('activate', 'forum', ['missing_comments']);

        $this->postJson(
            route('settings.plugins.manage.activate.store', [], false),
            [
                'pluginId' => [
                    'forum',
                ],
            ],
        )->assertForbidden();

        $this->assertFalse($this->handler->isActivated('forum'));
    }

    public function test_removal_lists_all_active_dependents(): void
    {
        $this->createPluginFixture('comments');
        $this->createPluginFixture('posts', ['vendor/comments' => '*']);
        $this->createPluginFixture('layout', ['vendor/posts' => '*']);
        $this->markActive(['comments', 'posts', 'layout']);

        $actions = [
            'deactivate' => 'deactivate.store',
            'delete' => 'destroy',
        ];

        foreach ($actions as $dialog => $action) {
            $this->assertBlockedDialog(
                $dialog,
                'comments',
                [
                    'posts',
                    'layout',
                ],
            );

            $this->postJson(
                route('settings.plugins.manage.'.$action, [], false),
                [
                    'pluginId' => [
                        'comments',
                    ],
                    'force' => 1,
                ],
            )->assertForbidden();

            $this->assertTrue($this->handler->isActivated('comments'));
        }

        $this->assertFileDoesNotExist(
            storage_path('operations.json'),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(PluginHandler::class, $this->handler);
        $this->app->instance(Operator::class, $this->operator);
        $this->withoutMiddleware();
    }

    private function assertBlockedDialog(string $operation, string $id, array $names): void
    {
        $url = route(
            'settings.plugins.manage.'.$operation,
            ['pluginId' => $id],
            false,
        );

        $html = $this->getJson($url)
            ->assertOk()
            ->json('result');

        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringNotContainsString('type="submit"', $html);

        foreach ($names as $name) {
            $this->assertStringContainsStringIgnoringCase($name, $html);
        }
    }

    private function markActive(array $ids): void
    {
        $active = [
            'status' => PluginHandler::STATUS_ACTIVATED,
            'version' => '1.0',
        ];

        app(ConfigManager::class)->setVal(
            'plugin.list',
            array_fill_keys($ids, $active),
        );
    }
}
