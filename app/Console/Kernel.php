<?php

/**
 * Kernel.php
 *
 * PHP version 7
 *
 * @category    Console
 * @package     App\Console
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace App\Console;

use App\ResetProvidersTrait;
use Exception;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use XePlugin;

/**
 * Class Kernel
 *
 * @category    Console
 * @package     App\Console
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
class Kernel extends ConsoleKernel
{
    use ResetProvidersTrait;

    /**
     * The bootstrap classes for the application.
     *
     * @var array
     */
    protected $bootstrappers = [
        \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        \App\Bootstrappers\LoadConfiguration::class,
        \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
        \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
        \Illuminate\Foundation\Bootstrap\SetRequestForConsole::class,
        \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
        \Illuminate\Foundation\Bootstrap\BootProviders::class,
    ];

    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\RouteListCommand::class,
        Commands\XeUpdate::class,
        Commands\OperationStatus::class,
        Commands\OperationLog::class,
        Commands\OperationReset::class,
        Commands\WidgetboxRepair::class,
        Commands\Trash\TrashCommand::class,
        Commands\Trash\TrashCleanCommand::class,
        Commands\Schema::class,
        Commands\TranslationImport::class,
        Commands\CacheClearPlus::class,
        Commands\StorageOptimize::class,
        Commands\Site\SiteHostUpdateCommand::class,
        Commands\Plugin\Make\PluginMakeCommand::class,
        Commands\Plugin\PluginInstallCommand::class,
        Commands\Plugin\PluginUpdateCommand::class,
        Commands\Plugin\PluginUninstallCommand::class,
        Commands\Plugin\PluginDeactivateCommand::class,
        Commands\Plugin\PluginActivateCommand::class,
        Commands\Plugin\PluginComposerSyncCommand::class,
        Commands\Plugin\PrivateUpdateCommand::class,
        Commands\Plugin\PluginPrivateInstallCommand::class,
        Commands\Plugin\Migrations\PluginMigrateCommand::class,
        Commands\Plugin\Migrations\PluginMigrateRollbackCommand::class,
        Commands\Plugin\Migrations\PluginMigrateRefreshCommand::class,
        Commands\Plugin\Migrations\PluginMigrateResetCommand::class,
        Commands\Plugin\Migrations\PluginMigrateMakeCommand::class,
        Commands\Plugin\Seeds\PluginSeederMakeCommand::class,
        Commands\Plugin\Seeds\PluginSeedCommand::class,
        Commands\Plugin\Make\ThemeMakeCommand::class,
        Commands\Plugin\Make\SkinMakeCommand::class,
        Commands\Plugin\Make\DynamicFieldMakeCommand::class,
        Commands\Plugin\Make\DynamicFieldSkinMakeCommand::class,
        Commands\CharsetConvert::class,
    ];

    // 명령과 스케줄은 같은 사이트별 활성 플러그인 목록을 사용한다.
    private ?array $activePlugins = null;

    /**
     * If true, except xe services.
     *
     * @var bool
     */
    protected $skipXE = false;

    /**
     * The commands that need to off XE services.
     *
     * @var array
     */
    protected $skipXECommands = [
        'view:clear',
        'down',
        'up',
    ];

    /**
     * Run the console application.
     *
     * @param \Symfony\Component\Console\Input\InputInterface $input input
     * @param \Symfony\Component\Console\Output\OutputInterface $output output
     * @return int
     */
    public function handle($input, $output = null)
    {
        $command = $input->getFirstArgument();

        if (in_array($command, $this->skipXECommands)) {
            $this->skipXE = true;
        }

        return parent::handle($input, $output);
    }

    /**
     * Bootstrap the application for artisan commands.
     *
     * @return void
     */
    public function bootstrap(bool $withXE = false)
    {
        if (! $this->commandsLoaded && ($this->skipXE || (! $withXE && ! $this->isInstalled()))) {
            $this->resetForFramework();
        }

        parent::bootstrap();
    }

    protected function schedule(Schedule $schedule)
    {
        foreach ($this->activePlugins() as $siteKey => $plugins) {
            foreach ($plugins as $id => $plugin) {
                if (! method_exists($plugin, 'schedule')) {
                    continue;
                }

                try {
                    $plugin->schedule($schedule, $siteKey);
                } catch (Exception $e) {
                    Log::warning("Failed to schedule plugin [{$id}] for site [{$siteKey}].", ['exception' => $e]);
                }
            }
        }
    }

    protected function commands()
    {
        require $this->app->basePath('routes/console.php');

        foreach ($this->activePlugins() as $siteKey => $plugins) {
            foreach ($plugins as $plugin) {
                if (! method_exists($plugin, 'commandClass')) {
                    continue;
                }

                // 여러 사이트에서 활성화한 플러그인의 명령도 한 번만 등록한다.
                foreach (Arr::wrap($plugin->commandClass($siteKey)) as $command) {
                    if (! in_array($command, $this->commands, true)) {
                        $this->commands[] = $command;
                    }
                }
            }
        }
    }

    /**
     * check xe installed
     *
     * @return bool
     */
    protected function isInstalled()
    {
        return file_exists($this->app->getInstalledPath());
    }

    /**
     * Redefine providers and command for framework activation.
     *
     * @return void
     */
    protected function resetForFramework()
    {
        $this->resetProviders();
        $this->setCommandBeforeInstall();
    }

    /**
     * Define commands for previously installation
     *
     * @return void
     */
    protected function setCommandBeforeInstall()
    {
        $this->commands = [
            Commands\RouteListCommand::class,
            Commands\XeInstall::class,
        ];
    }

    private function activePlugins(): array
    {
        if ($this->skipXE || ! $this->isInstalled()) {
            return [];
        }

        if ($this->activePlugins !== null) {
            return $this->activePlugins;
        }

        $plugins = [];

        $configs = $this->app['db']->table('config')->where('name', 'plugin')->get([
            'site_key',
            'vars',
        ]);

        foreach ($configs as $config) {
            $vars = json_dec($config->vars, true);

            foreach ($vars['list'] ?? [] as $id => $settings) {
                if (($settings['status'] ?? null) !== 'activated') {
                    continue;
                }

                $entity = XePlugin::getPlugin($id);

                if ($entity === null) {
                    Log::warning("Plugin [{$id}] not found for site [{$config->site_key}].");

                    continue;
                }

                $plugins[$config->site_key][$id] = $entity->getObject();
            }
        }

        return $this->activePlugins = $plugins;
    }
}
