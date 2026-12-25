<?php

/**
 * Class Composer
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Composer
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Plugin\Composer;

use Composer\Autoload\ClassLoader;
use Composer\Factory;
use Composer\Json\JsonFile;
use Composer\Package\Locker;
use Composer\Plugin\CommandEvent;
use Composer\Repository\InstalledRepository;
use Composer\Repository\PlatformRepository;
use Composer\Repository\RootPackageRepository;
use Composer\Script\Event;
use FilesystemIterator;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use JsonException;
use RuntimeException;
use SensitiveParameter;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class Composer
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Composer
{
    private const array PLUGIN_COMPOSER_SYNC_COMMANDS = [
        'update',
        'install',
    ];

    private const string ROOT_COMPOSER_FILE_PATH = 'composer.json';

    private const string PLUGIN_DIRECTORY_PATH = 'plugins';

    private const string PLUGIN_COMPOSER_FILE_PATH = 'storage/app/composer.plugins.json';

    private const string INSTALLED_MARKER_FILE_PATH = 'storage/app/installed';

    private const array DEFAULT_PLUGIN_REQUIREMENTS = [
        'xpressengine-plugin/board' => '*',
        'xpressengine-plugin/ckeditor' => '*',
        'xpressengine-plugin/claim' => '*',
        'xpressengine-plugin/comment' => '*',
        'xpressengine-plugin/demo_import' => '*',
        'xpressengine-plugin/news_client' => '*',
        'xpressengine-plugin/page' => '*',
        'xpressengine-plugin/together' => '*',
        'xpressengine-plugin/widget_page' => '*',
    ];

    private static string $pluginRepositoryHost = 'store.xehub.io';

    private static ?string $pluginRepositoryToken = null;

    private function __construct()
    {
    }

    public static function setPackagistUrl(string $packagistUrl): void
    {
        self::$pluginRepositoryHost = $packagistUrl;
    }

    public static function setPackagistToken(#[SensitiveParameter] ?string $authToken): void
    {
        self::$pluginRepositoryToken = $authToken;
    }

    public static function command(CommandEvent $commandEvent): void
    {
        $command = $commandEvent->getCommandName();

        if (self::shouldSeedDefaultPluginRequirements($command)) {
            $pluginComposerFileWriter = self::resolvePluginComposerFileWriter();

            foreach (self::defaultPluginRequirements($command) as $packageName => $packageVersion) {
                $pluginComposerFileWriter->addRequire($packageName, $packageVersion);
            }

            self::writePluginComposerFile(
                $pluginComposerFileWriter,
            );

            $commandEvent->getOutput()->writeln(
                'xpressengine : The bundle plugin is added to <info>composer require</info>',
            );
        }
    }

    public static function preUpdateOrInstall(Event $event): void
    {
        if (self::$pluginRepositoryToken !== null) {
            $event->getIO()->setAuthentication(
                self::$pluginRepositoryHost,
                self::$pluginRepositoryToken
            );
        }
    }

    public static function postInstall(Event $event): void
    {
        self::syncInstalledPluginRequirements($event);
    }

    public static function postUpdate(Event $event): void
    {
        self::syncInstalledPluginRequirements($event);
    }

    public static function postAutoloadDump(Event $event): void
    {
        $loader = require_once $event->getComposer()->getConfig()->get('vendor-dir').'/autoload.php';

        // Keep the running Composer CLI's dependencies ahead of the newly installed ones.
        if ($loader instanceof ClassLoader) {
            $loader->unregister();
            $loader->register(false);
        }

        self::clearBootstrapCaches();
    }

    /**
     * @return array<string, string>
     */
    private static function defaultPluginRequirements(string $command): array
    {
        $requirements = self::DEFAULT_PLUGIN_REQUIREMENTS;

        if ($command !== 'install') {
            return $requirements;
        }

        // The merge plugin resolves newly added requirements again during the first install.
        $lock = new JsonFile(Factory::getLockFile(Factory::getComposerFile()));

        if ($lock->exists()) {
            foreach ($lock->read()['packages'] as $package) {
                if (isset($requirements[$package['name']])) {
                    $requirements[$package['name']] = $package['version'];
                }
            }
        }

        return $requirements;
    }

    private static function shouldSeedDefaultPluginRequirements(string $commandName): bool
    {
        if (! in_array($commandName, self::PLUGIN_COMPOSER_SYNC_COMMANDS, true)) {
            return false;
        }

        if (! file_exists(self::PLUGIN_COMPOSER_FILE_PATH)) {
            return true;
        }

        if (file_exists(self::INSTALLED_MARKER_FILE_PATH) || is_dir(self::PLUGIN_DIRECTORY_PATH)) {
            return false;
        }

        $pluginComposerFileContents = file_get_contents(
            self::PLUGIN_COMPOSER_FILE_PATH,
        );

        if ($pluginComposerFileContents === false) {
            return false;
        }

        $pluginComposerData = json_decode(
            $pluginComposerFileContents,
            associative: true,
        );

        if (! is_array($pluginComposerData)) {
            return false;
        }

        $requiredPackages = $pluginComposerData['require'] ?? null;

        return $requiredPackages === [];
    }

    private static function verifyMergedRequirements(Event $event): void
    {
        $composer = $event->getComposer();
        $root = $composer->getPackage();
        $file = Factory::getComposerFile();

        // The merge plugin can roll back a nested update without refreshing the outer Composer's locker.
        $locker = new Locker(
            $event->getIO(),
            new JsonFile(Factory::getLockFile($file)),
            $composer->getInstallationManager(),
            file_get_contents($file),
        );
        $packages = new InstalledRepository([
            $locker->getLockedRepository(),
            new RootPackageRepository(clone $root),
        ]);

        $missing = [];

        foreach ($root->getRequires() as $name => $requirement) {
            if (PlatformRepository::isPlatformPackage($name)) {
                continue;
            }

            if (! $packages->findPackagesWithReplacersAndProviders(
                $name,
                $requirement->getConstraint()
            )) {
                $missing[] = $name.' ('.$requirement->getPrettyConstraint().')';
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Composer merge failed: the lock file does not satisfy '.implode(
                    ', ',
                    $missing
                ).'. '.
                'Check storage/app/composer.plugins.json, composer.user.json and the package sources in privates/.',
            );
        }
    }

    private static function syncInstalledPluginRequirements(Event $event): void
    {
        self::verifyMergedRequirements($event);
        $pluginComposerFileWriter = self::resolvePluginComposerFileWriter();
        $pluginComposerDataBeforeReset = $pluginComposerFileWriter->all();

        $pluginComposerFileWriter->reset();

        self::assertInitialPluginInstallationSucceeded(
            $pluginComposerDataBeforeReset,
            $pluginComposerFileWriter->all(),
        );

        self::writePluginComposerFile(
            $pluginComposerFileWriter,
            sync: true,
        );
    }

    private static function assertInitialPluginInstallationSucceeded(
        array $beforeResetData,
        array $afterResetData
    ): void {
        if (file_exists(self::INSTALLED_MARKER_FILE_PATH)) {
            return;
        }

        if (! self::hasDefaultPluginRequirements($beforeResetData)) {
            return;
        }

        if (is_dir(self::PLUGIN_DIRECTORY_PATH) && ! self::hasNoInstalledPlugins($afterResetData)) {
            return;
        }

        throw new RuntimeException(
            'Initial XE plugin installation did not produce any installed plugins. '.
            'Check composer merge-plugin, allow-plugins, repository access, and composer.lock state.',
        );
    }

    private static function hasDefaultPluginRequirements(array $pluginComposerData): bool
    {
        $requiredPackages = $pluginComposerData['require'] ?? null;

        if (! is_array($requiredPackages)) {
            return false;
        }

        return array_intersect_key(
            $requiredPackages,
            self::DEFAULT_PLUGIN_REQUIREMENTS,
        ) !== [];
    }

    private static function hasNoInstalledPlugins(array $pluginComposerData): bool
    {
        $requiredPackages = $pluginComposerData['require'] ?? null;
        $replacedPackages = $pluginComposerData['replace'] ?? null;

        return $requiredPackages === [] && $replacedPackages === [];
    }

    private static function clearBootstrapCaches(): void
    {
        if (defined('__RUN_IN_ARTISAN__')) {
            $application = Application::getInstance();
        } else {
            $application = new Application(getcwd());
            (new LoadEnvironmentVariables())->bootstrap($application);
        }

        $routeCachePath = $application->getCachedRoutesPath();

        if (file_exists($routeCachePath) && ! @unlink($routeCachePath)) {
            clearstatcache(true, $routeCachePath);

            if (file_exists($routeCachePath)) {
                throw new RuntimeException("Failed to remove the stale route cache at [{$routeCachePath}].");
            }
        }

        self::deleteExistingFile($application->getCachedPackagesPath());
        self::deleteExistingFile($application->getCachedServicesPath());
        self::deleteExistingFile($application->getCachedPluginsPath());

        $proxiesPath = $application->proxiesPath();

        if (is_dir($proxiesPath) === false) {
            return;
        }

        $proxyFiles = new FilesystemIterator(
            directory: $proxiesPath,
            flags: FilesystemIterator::SKIP_DOTS,
        );

        foreach ($proxyFiles as $proxyFile) {
            if ($proxyFile->isFile()) {
                @unlink($proxyFile->getPathname());
            }
        }
    }

    private static function deleteExistingFile(string $filePath): void
    {
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    private static function writePluginComposerFile(
        ComposerFileWriter $pluginComposerFileWriter,
        bool $sync = false
    ): void {
        try {
            $pluginComposerFileWriter->write($sync);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                message: 'Failed to encode XE plugin composer data.',
                code: 0,
                previous: $exception,
            );
        }
    }

    private static function resolvePluginComposerFileWriter(): ComposerFileWriter
    {
        $metaFileReader = new MetaFileReader(self::ROOT_COMPOSER_FILE_PATH);
        $pluginScanner = new PluginScanner(
            metaFileReader: $metaFileReader,
            pluginDirectory: self::PLUGIN_DIRECTORY_PATH,
            basePath: '',
        );

        return new ComposerFileWriter(
            composerFilePath: self::PLUGIN_COMPOSER_FILE_PATH,
            pluginScanner: $pluginScanner,
        );
    }
}
