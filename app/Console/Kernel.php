<?php

/**
 * Class Kernel
 *
 * @category    Console
 * @package     App\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console;

use App\Bootstrappers\LoadConfiguration;
use App\Console\Commands\Cache\ClearCacheCommand;
use App\Console\Commands\Component\ComponentListCommand;
use App\Console\Commands\Component\Types\EditorListCommand;
use App\Console\Commands\Component\Types\FieldSkinListCommand;
use App\Console\Commands\Component\Types\FieldTypeListCommand;
use App\Console\Commands\Component\Types\ModuleListCommand;
use App\Console\Commands\Component\Types\SettingsSkinListCommand;
use App\Console\Commands\Component\Types\SettingsThemeListCommand;
use App\Console\Commands\Component\Types\SkinListCommand;
use App\Console\Commands\Component\Types\ThemeListCommand;
use App\Console\Commands\Component\Types\UiObjectListCommand;
use App\Console\Commands\Component\Types\WidgetListCommand;
use App\Console\Commands\Database\CacheSchemaCommand;
use App\Console\Commands\Database\ConvertCharsetCommand;
use App\Console\Commands\MediaLibrary\NormalizeFileTitlesCommand;
use App\Console\Commands\Operation\OperationLogCommand;
use App\Console\Commands\Operation\OperationResetCommand;
use App\Console\Commands\Operation\OperationStatusCommand;
use App\Console\Commands\Plugin\Make\PluginCacheTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginCastMakeCommand;
use App\Console\Commands\Plugin\Make\PluginChannelMakeCommand;
use App\Console\Commands\Plugin\Make\PluginClassMakeCommand;
use App\Console\Commands\Plugin\Make\PluginCommandMakeCommand;
use App\Console\Commands\Plugin\Make\PluginComponentMakeCommand;
use App\Console\Commands\Plugin\Make\PluginConfigMakeCommand;
use App\Console\Commands\Plugin\Make\PluginControllerMakeCommand;
use App\Console\Commands\Plugin\Make\PluginEnumMakeCommand;
use App\Console\Commands\Plugin\Make\PluginEventMakeCommand;
use App\Console\Commands\Plugin\Make\PluginExceptionMakeCommand;
use App\Console\Commands\Plugin\Make\PluginFactoryMakeCommand;
use App\Console\Commands\Plugin\Make\PluginInterfaceMakeCommand;
use App\Console\Commands\Plugin\Make\PluginJobMakeCommand;
use App\Console\Commands\Plugin\Make\PluginJobMiddlewareMakeCommand;
use App\Console\Commands\Plugin\Make\PluginListenerMakeCommand;
use App\Console\Commands\Plugin\Make\PluginMailMakeCommand;
use App\Console\Commands\Plugin\Make\PluginMiddlewareMakeCommand;
use App\Console\Commands\Plugin\Make\PluginMigrationMakeCommand;
use App\Console\Commands\Plugin\Make\PluginModelMakeCommand;
use App\Console\Commands\Plugin\Make\PluginNotificationMakeCommand;
use App\Console\Commands\Plugin\Make\PluginNotificationsTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginObserverMakeCommand;
use App\Console\Commands\Plugin\Make\PluginPolicyMakeCommand;
use App\Console\Commands\Plugin\Make\PluginProviderMakeCommand;
use App\Console\Commands\Plugin\Make\PluginQueueBatchesTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginQueueFailedTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginQueueTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginRequestMakeCommand;
use App\Console\Commands\Plugin\Make\PluginResourceMakeCommand;
use App\Console\Commands\Plugin\Make\PluginRuleMakeCommand;
use App\Console\Commands\Plugin\Make\PluginScopeMakeCommand;
use App\Console\Commands\Plugin\Make\PluginSessionTableMakeCommand;
use App\Console\Commands\Plugin\Make\PluginTestMakeCommand;
use App\Console\Commands\Plugin\Make\PluginTraitMakeCommand;
use App\Console\Commands\Plugin\Make\PluginViewMakeCommand;
use App\Console\Commands\Plugin\Migrations\PluginMigrateCommand;
use App\Console\Commands\Plugin\Migrations\PluginMigrateRefreshCommand;
use App\Console\Commands\Plugin\Migrations\PluginMigrateResetCommand;
use App\Console\Commands\Plugin\Migrations\PluginMigrateRollbackCommand;
use App\Console\Commands\Plugin\PluginActivate;
use App\Console\Commands\Plugin\PluginComposerSync;
use App\Console\Commands\Plugin\PluginDeactivate;
use App\Console\Commands\Plugin\PluginInstall;
use App\Console\Commands\Plugin\PluginListCommand;
use App\Console\Commands\Plugin\PluginPrivateInstall;
use App\Console\Commands\Plugin\PluginPrivateUpdateCommand;
use App\Console\Commands\Plugin\PluginUninstall;
use App\Console\Commands\Plugin\PluginUpdate;
use App\Console\Commands\Plugin\Scaffolds\DynamicFieldMake;
use App\Console\Commands\Plugin\Scaffolds\DynamicFieldSkinMake;
use App\Console\Commands\Plugin\Scaffolds\PluginMake;
use App\Console\Commands\Plugin\Scaffolds\SkinMake;
use App\Console\Commands\Plugin\Scaffolds\ThemeMake;
use App\Console\Commands\Plugin\Seeds\PluginSeedCommand;
use App\Console\Commands\Plugin\Seeds\PluginSeederMakeCommand;
use App\Console\Commands\Routing\RouteListCommand;
use App\Console\Commands\Site\SiteHostUpdateCommand;
use App\Console\Commands\Storage\OptimizeStorageCommand;
use App\Console\Commands\Translation\ImportTranslationsCommand;
use App\Console\Commands\Trash\TrashCleanCommand;
use App\Console\Commands\Trash\TrashCommand;
use App\Console\Commands\WidgetboxRepairCommand;
use App\Console\Commands\XeDoctorCommand;
use App\Console\Commands\XeInstallCommand;
use App\Console\Commands\XeUpdateCommand;
use App\Facades\XePlugin;
use App\ResetProvidersTrait;
use Exception;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Bootstrap\RegisterFacades;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use LogicException;
use Symfony\Component\Console\Input\InputInterface;
use Xpressengine\Foundation\Application as XeApplication;
use Xpressengine\Plugin\Exceptions\PluginFileNotFoundException;

/**
 * Class Kernel
 *
 * @category    Console
 * @package     App\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Kernel extends ConsoleKernel
{
    use ResetProvidersTrait;

    private const string CONSOLE_ROUTE_PATH = 'routes/console.php';

    private const string PLUGIN_SCHEDULE_METHOD = 'schedule';

    private const string PLUGIN_COMMAND_CLASS_METHOD = 'commandClass';

    /**
     * The bootstrap classes for the application.
     *
     * @var array<string>
     */
    protected $bootstrappers = [
        LoadEnvironmentVariables::class,
        LoadConfiguration::class,
        HandleExceptions::class,
        RegisterFacades::class,
        SetRequestForConsole::class,
        RegisterProviders::class,
        BootProviders::class,
    ];

    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        RouteListCommand::class,
        XeUpdateCommand::class,
        XeDoctorCommand::class,
        NormalizeFileTitlesCommand::class,
        PluginListCommand::class,
        ComponentListCommand::class,
        EditorListCommand::class,
        FieldSkinListCommand::class,
        FieldTypeListCommand::class,
        ModuleListCommand::class,
        SettingsSkinListCommand::class,
        SettingsThemeListCommand::class,
        SkinListCommand::class,
        ThemeListCommand::class,
        UiObjectListCommand::class,
        WidgetListCommand::class,
        PluginCacheTableMakeCommand::class,
        PluginCastMakeCommand::class,
        PluginChannelMakeCommand::class,
        PluginClassMakeCommand::class,
        PluginCommandMakeCommand::class,
        PluginComponentMakeCommand::class,
        PluginConfigMakeCommand::class,
        PluginControllerMakeCommand::class,
        PluginEnumMakeCommand::class,
        PluginEventMakeCommand::class,
        PluginExceptionMakeCommand::class,
        PluginFactoryMakeCommand::class,
        PluginInterfaceMakeCommand::class,
        PluginJobMakeCommand::class,
        PluginJobMiddlewareMakeCommand::class,
        PluginListenerMakeCommand::class,
        PluginMailMakeCommand::class,
        PluginMiddlewareMakeCommand::class,
        PluginModelMakeCommand::class,
        PluginNotificationMakeCommand::class,
        PluginNotificationsTableMakeCommand::class,
        PluginObserverMakeCommand::class,
        PluginPolicyMakeCommand::class,
        PluginProviderMakeCommand::class,
        PluginQueueBatchesTableMakeCommand::class,
        PluginQueueFailedTableMakeCommand::class,
        PluginQueueTableMakeCommand::class,
        PluginRequestMakeCommand::class,
        PluginResourceMakeCommand::class,
        PluginRuleMakeCommand::class,
        PluginScopeMakeCommand::class,
        PluginSessionTableMakeCommand::class,
        PluginTestMakeCommand::class,
        PluginTraitMakeCommand::class,
        PluginViewMakeCommand::class,
        OperationStatusCommand::class,
        OperationLogCommand::class,
        OperationResetCommand::class,
        WidgetboxRepairCommand::class,
        TrashCommand::class,
        TrashCleanCommand::class,
        CacheSchemaCommand::class,
        ImportTranslationsCommand::class,
        ClearCacheCommand::class,
        OptimizeStorageCommand::class,
        SiteHostUpdateCommand::class,
        PluginMake::class,
        PluginInstall::class,
        PluginUpdate::class,
        PluginUninstall::class,
        PluginDeactivate::class,
        PluginActivate::class,
        PluginComposerSync::class,
        PluginPrivateUpdateCommand::class,
        PluginPrivateInstall::class,
        PluginMigrateCommand::class,
        PluginMigrateRollbackCommand::class,
        PluginMigrateRefreshCommand::class,
        PluginMigrateResetCommand::class,
        PluginMigrationMakeCommand::class,
        PluginSeederMakeCommand::class,
        PluginSeedCommand::class,
        ThemeMake::class,
        SkinMake::class,
        DynamicFieldMake::class,
        DynamicFieldSkinMake::class,
        ConvertCharsetCommand::class,
    ];

    protected array $scheduledPlugins = [];

    private bool $pluginMethodsRegistered = false;

    protected $skipXE = false;

    protected array $frameworkOnlyCommands = [
        'config:clear',
        'view:clear',
        'xe:doctor',
        'down',
        'up',
        'phpstan',
        'phpstan.phar',
    ];

    protected array $frameworkOnlyOptions = [
        '--version',
        '-V',
    ];

    public function handle($input, $output = null): int
    {
        if ($this->shouldBootstrapWithoutXE($input)) {
            $this->skipXE = true;
        }

        return parent::handle($input, $output);
    }

    public function bootstrap(bool $withXE = false): void
    {
        if ($this->shouldBootstrapForFramework($withXE)) {
            $this->resetForFramework();
        }

        parent::bootstrap();
    }

    protected function schedule(Schedule $schedule): void
    {
        $schedule->call([\Xpressengine\MediaLibrary\Actions\ReceiveUploadChunk::class, 'prune'])
            ->name('media-library:prune-uploads')->hourly();
        $this->registerPluginMethods();

        foreach ($this->scheduledPlugins as $siteKey => $plugins) {
            foreach ($plugins as $id => $plugin) {
                try {
                    $plugin->{self::PLUGIN_SCHEDULE_METHOD}($schedule, $siteKey);
                } catch (Exception $exception) {
                    $this->logPluginScheduleFailure($siteKey, $id, $exception);
                }
            }
        }
    }

    protected function commands(): void
    {
        $this->registerPluginMethods();
        $this->loadConsoleRoutes();
    }

    private function registerPluginMethods(): void
    {
        if ($this->pluginMethodsRegistered || ! $this->canRegisterPluginMethods()) {
            return;
        }

        $configs = $this->app->make('db')->table('config')->where('name', 'plugin')->get([
            'site_key',
            'vars',
        ]);

        foreach ($configs as $config) {
            $siteKey = (string) $config->site_key;
            $vars = json_dec($config->vars, true);
            $this->ensureScheduledPluginBucket($siteKey);

            foreach ($this->activatedPluginIds($vars) as $id) {
                $this->registerActivatedPluginMethods((string) $id, $siteKey);
            }
        }

        $this->pluginMethodsRegistered = true;
    }

    private function canRegisterPluginMethods(): bool
    {
        return $this->skipXE === false && $this->xeApplication()->isInstalled();
    }

    private function ensureScheduledPluginBucket(string $siteKey): void
    {
        if (! isset($this->scheduledPlugins[$siteKey])) {
            $this->scheduledPlugins[$siteKey] = [];
        }
    }

    private function activatedPluginIds(array $vars): array
    {
        $plugins = Arr::get($vars, 'list', []);
        $activatedPlugins = array_filter($plugins, static function (array $plugin): bool {
            return Arr::get($plugin, 'status') === 'activated';
        });

        return array_keys($activatedPlugins);
    }

    private function registerActivatedPluginMethods(string $id, string $siteKey): void
    {
        $entity = XePlugin::getPlugin($id);

        if ($entity === null) {
            Log::warning("Plugin [{$id}] not found for site [{$siteKey}].");

            return;
        }

        try {
            $plugin = $entity->getObject();
        } catch (PluginFileNotFoundException) {
            Log::warning("Plugin [{$id}] has no entry file for site [{$siteKey}]; skipped.");

            return;
        }

        $this->registerPluginSchedule($plugin, $siteKey);
        $this->registerPluginCommands($plugin, $siteKey);
    }

    private function registerPluginSchedule(object $plugin, string $siteKey): void
    {
        $supportsSchedule = method_exists($plugin, self::PLUGIN_SCHEDULE_METHOD);

        if (! $supportsSchedule) {
            return;
        }

        $this->scheduledPlugins[$siteKey][$plugin->getId()] = $plugin;
    }

    private function registerPluginCommands(object $plugin, string $siteKey): void
    {
        if (! method_exists($plugin, self::PLUGIN_COMMAND_CLASS_METHOD)) {
            return;
        }

        foreach (Arr::wrap($plugin->{self::PLUGIN_COMMAND_CLASS_METHOD}($siteKey)) as $command) {
            if (! in_array($command, $this->commands, true)) {
                $this->commands[] = $command;
            }
        }
    }

    private function logPluginScheduleFailure(string $siteKey, string $id, Exception $exception): void
    {
        Log::warning("Failed to schedule plugin [{$id}] for site [{$siteKey}].", [
            'exception' => $exception,
        ]);
    }

    private function loadConsoleRoutes(): void
    {
        require $this->xeApplication()->basePath(self::CONSOLE_ROUTE_PATH);
    }

    private function shouldBootstrapForFramework(bool $withXE): bool
    {
        return ! $this->commandsLoaded && ($this->skipXE || (! $withXE && ! $this->isInstalled()));
    }

    private function shouldBootstrapWithoutXE(InputInterface $input): bool
    {
        $command = $input->getFirstArgument();

        return in_array($command, $this->frameworkOnlyCommands, true)
            || $input->hasParameterOption($this->frameworkOnlyOptions);
    }

    private function isInstalled(): bool
    {
        return file_exists($this->xeApplication()->getInstalledPath());
    }

    private function resetForFramework(): void
    {
        $this->resetProviders();
        $this->setFrameworkOnlyCommands();
    }

    private function setFrameworkOnlyCommands(): void
    {
        $this->commands = [
            RouteListCommand::class,
            XeInstallCommand::class,
            XeDoctorCommand::class,
        ];
    }

    private function xeApplication(): XeApplication
    {
        if (! $this->app instanceof XeApplication) {
            throw new LogicException(message: 'XE Kernel requires an Xpressengine application instance.');
        }

        return $this->app;
    }
}
