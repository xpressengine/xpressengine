<?php

/**
 * Class PluginServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Skins\Plugin\PluginSettingsSkin;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugin\Composer\ComposerFileWriter;
use Xpressengine\Plugin\Constants\PluginFiles;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\Migrations\PluginMigrator;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;
use Xpressengine\Register\Container;

/**
 * Class PluginServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginServiceProvider extends ServiceProvider
{
    /**
     * Boot the service provider.
     *
     * @return void
     */
    public function boot()
    {
        PluginCollection::setConfig($this->app->make(ConfigManager::class));

        // boot plugins
        $this->app->booted(function ($app) {
            $pluginHandler = $app[PluginHandler::class];

            $app['events']->dispatch('booting.plugins', [$pluginHandler]);

            $pluginHandler->bootPlugins();

            $app['events']->dispatch('booted.plugins', [$pluginHandler]);
        });

        $this->registerSettingsPermissions();
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->registerPluginRegister();
        $this->registerPluginScanner();
        $this->registerPluginProvider();
        $this->registerComposerWriter();
        $this->registerPluginHandler();
        $this->registerMigrator();
    }

    /**
     * Register the plugin register.
     *
     * @return void
     */
    protected function registerPluginRegister()
    {
        $this->app->singleton(
            'xe.pluginRegister',
            function ($app) {
                /** @var InterceptionHandler $interception */
                $interception = $app[InterceptionHandler::class];
                $pluginRegister = $interception->proxy(PluginRegister::class, 'PluginRegister');

                /** @var Container $register */
                $register = $app[Container::class];
                $pluginRegister = new $pluginRegister($register);

                // register skin for Plugin settings page
                $pluginRegister->add(PluginSettingsSkin::class);

                return $pluginRegister;
            },
        );
        $this->app->alias('xe.pluginRegister', PluginRegister::class);
    }

    /**
     * Register the plugin scanner.
     *
     * @return void
     */
    protected function registerPluginScanner()
    {
        $this->app->singleton(
            PluginScanner::class,
            function ($app) {
                $metaFileReader = new MetaFileReader(PluginFiles::COMPOSER_FILE);

                return new PluginScanner(
                    $metaFileReader,
                    $app['path.plugins'],
                    $app['path.base'],
                );
            },
        );
    }

    /**
     * Register the plugin handler.
     *
     * @return void
     */
    protected function registerPluginHandler()
    {
        $this->app->singleton(
            PluginHandler::class,
            function ($app) {
                $app['view']->addLocation($app['path.plugins']);

                $repo = new PluginRepository(
                    $app['files'],
                    $app[PluginScanner::class],
                    $app->getCachedPluginsPath(),
                );

                /** @var InterceptionHandler $interception */
                $interception = $app[InterceptionHandler::class];
                $pluginHandler = $interception->proxy(PluginHandler::class, 'XePlugin');

                $pluginHandler = new $pluginHandler(
                    $repo,
                    $app[PluginProvider::class],
                    $app['view'],
                    $app[PluginRegister::class],
                    $app,
                );

                $pluginHandler->setConfig($app[ConfigManager::class]);

                return $pluginHandler;
            },
        );

        $this->app->alias(PluginHandler::class, 'xe.plugin');
    }

    /**
     * Register the plugin provider.
     *
     * @return void
     */
    protected function registerPluginProvider()
    {
        $this->app->singleton(
            PluginProvider::class,
            function ($app) {
                $url = $app['config']->get('xe.plugin.api.url');
                $auth = $app['config']->get('xe.plugin.api.auth');

                return new PluginProvider($url, $auth);
            },
        );

        $this->app->alias(PluginProvider::class, 'xe.plugin.provider');
    }

    /**
     * Register the composer writer.
     *
     * @return void
     */
    protected function registerComposerWriter()
    {
        $this->app->singleton(
            ComposerFileWriter::class,
            function ($app) {
                return new ComposerFileWriter(
                    storage_path('app/composer.plugins.json'),
                    $app[PluginScanner::class],
                );
            },
        );

        $this->app->alias(ComposerFileWriter::class, 'xe.plugin.writer');
    }

    /**
     * Register the migrator service.
     *
     * @return void
     */
    protected function registerMigrator()
    {
        $this->app->singleton(
            PluginMigrator::class,
            function ($app) {
                $repository = $app['migration.repository'];

                return new PluginMigrator($repository, $app['db'], $app['files']);
            },
        );
    }

    /**
     * Register the settings permission.
     *
     * @return void
     */
    private function registerSettingsPermissions()
    {
        $this->app->make('events')->listen(RouteMatched::class, function ($event) {
            $register = $this->app->make(Container::class);

            $permissions = [
                'plugin' => [
                    'title' => xe_trans('xe::plugin').' '.xe_trans('xe::manage'),
                    'tab' => xe_trans('xe::plugin'),
                ],
            ];

            foreach ($permissions as $id => $permission) {
                $register->push('settings/permission', $id, $permission);
            }
        });
    }
}
