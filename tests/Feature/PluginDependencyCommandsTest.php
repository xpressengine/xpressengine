<?php

namespace Tests\Feature;

use App\Console\Commands\Plugin\PluginActivate;
use App\Console\Commands\Plugin\PluginUninstall;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\PluginSandboxTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Translation\Translator;

final class PluginDependencyCommandsTest extends PluginSandboxTestCase
{
    public function test_localizes_missing_activation_dependency(): void
    {
        $this->createRequiringPlugin('guardboard', 'xpressengine-plugin/guardcomment');

        $translator = app(Translator::class);
        $translator->setLocales(['ko']);

        $messages = require resource_path('lang/common.php');

        foreach (['pluginActivationBlocked', 'installRequiredPlugins'] as $key) {
            $translator->save('xe::'.$key, 'ko', $messages[$key]['ko']);
        }

        $command = new PluginActivate(
            $this->operator,
            $this->handler,
            app(PluginProvider::class),
        );

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        self::assertSame(1, $tester->execute([
            'plugin' => [
                'guardboard',
            ],
        ]));
        self::assertStringContainsString('설치', $tester->getDisplay());
        self::assertStringContainsString('guardcomment (^1)', $tester->getDisplay());
        self::assertFalse($this->handler->isActivated('guardboard'));
    }

    public function test_blocked_force_uninstall_keeps_plugins_active(): void
    {
        $this->createRequiringPlugin('guardtheme', 'vendor/guardbase');

        foreach (['guardfirst', 'guardbase'] as $id) {
            $this->createPluginFixture($id);
            mkdir(plugins_path($id.'/vendor'));
        }

        $active = [
            'status' => PluginHandler::STATUS_ACTIVATED,
            'version' => '1.0',
        ];

        app(ConfigManager::class)->setVal(
            'plugin.list',
            [
                'guardfirst' => $active,
                'guardbase' => $active,
                'guardtheme' => $active,
            ],
        );

        $command = new PluginUninstall(
            $this->operator,
            $this->handler,
            app(PluginProvider::class),
            app(Filesystem::class),
        );

        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        $exitCode = $tester->execute(
            [
                'plugin' => [
                    'guardfirst',
                    'guardbase',
                ],
                '--force' => true,
            ],
            ['interactive' => false],
        );

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('guardtheme', $tester->getDisplay());
        self::assertTrue($this->handler->isActivated('guardfirst'));
        self::assertTrue($this->handler->isActivated('guardbase'));
        self::assertDirectoryExists(plugins_path('guardbase'));
    }

    private function createRequiringPlugin(string $id, string $package): void
    {
        $this->createPluginFixture($id);

        file_put_contents(
            plugins_path($id.'/composer.json'),
            json_encode(
                [
                    'name' => 'vendor/'.$id,
                    'version' => '1.0',
                    'require' => [
                        $package => '^1',
                    ],
                ],
                JSON_THROW_ON_ERROR,
            ),
        );
    }
}
