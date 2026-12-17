<?php

/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace Xpressengine\Plugin\Composer;

use Composer\Autoload\ClassLoader;
use Composer\Factory;
use Composer\Installer\InstallerEvent;
use Composer\Json\JsonFile;
use Composer\Package\Locker;
use Composer\Plugin\CommandEvent;
use Composer\Repository\InstalledRepository;
use Composer\Repository\PlatformRepository;
use Composer\Repository\RootPackageRepository;
use Composer\Script\Event;
use FilesystemIterator;
use RuntimeException;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;

/**
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class Composer
{
    protected static $composerFile = 'composer.json';

    protected static $pluginsDir = 'plugins';

    protected static $packagistUrl = 'store.xehub.io';

    protected static $packagistToken = null;

    protected static $pluginComposerFile = 'storage/app/composer.plugins.json';

    public static $basePlugins = [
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

    /**
     * set target packagist url
     *
     * @param  string  $packagistUrl  target packagist url
     *
     * @return void
     */
    public static function setPackagistUrl($packagistUrl)
    {
        self::$packagistUrl = $packagistUrl;
    }

    /**
     * set packagist auth token
     *
     * @param  string  $authToken  auth token(site token)
     *
     * @return void
     */
    public static function setPackagistToken($authToken)
    {
        self::$packagistToken = $authToken;
    }

    /**
     * composer가 실행될 때 호출된다. composer.plugins.json 파일이 있는지 조사하고, 생성한다.
     *
     * @param  CommandEvent  $event  composer가 제공하는 event
     *
     * @return void
     */
    public static function command(CommandEvent $event)
    {
        if (
            ! in_array($event->getCommandName(), [
                'update',
                'install',
            ], true)
            || ! static::shouldSeedPluginRequirements()
        ) {
            return;
        }

        $writer = static::getWriter();

        foreach (static::$basePlugins as $name => $version) {
            $writer->addRequire($name, $version);
        }

        $writer->write();

        $event->getOutput()->writeln('xpressengine : The bundle plugin is added to <info>composer require</info>');
    }

    /**
     * preUpdateOrInstall
     *
     * @param  Event  $event  event object
     *
     * @return void
     */
    public static function preUpdateOrInstall(Event $event)
    {
    }

    /**
     * postDependenciesSolving
     *
     * @param  InstallerEvent  $event  event object
     *
     * @return void
     */
    public static function postDependenciesSolving(InstallerEvent $event)
    {
        if (static::$packagistUrl !== null && static::$packagistToken !== null) {
            $event->getIO()->setAuthentication(static::$packagistUrl, static::$packagistToken);
        }
    }

    /**
     * Handle the post-install Composer event.
     *
     * @param  Event  $event  composer event object
     * @return void
     */
    public static function postInstall(Event $event)
    {
        static::postUpdateOrInstall($event);
    }

    /**
     * Handle the post-update Composer event.
     *
     * @param  Event  $event  composer event object
     * @return void
     */
    public static function postUpdate(Event $event)
    {
        static::postUpdateOrInstall($event);
    }

    /**
     * Handle the post-update or post-install Composer event.
     *
     * @param  Event  $event  composer event object
     * @return void
     */
    public static function postUpdateOrInstall(Event $event)
    {
        self::verifyMergedRequirements($event);
        $writer = static::getWriter();
        $before = $writer->all();
        $writer->reset();
        $after = $writer->all();
        if (! file_exists('storage/app/installed')
            && array_intersect_key($before['require'] ?? [], static::$basePlugins) !== []
            && ($after['require'] ?? []) === []
            && ($after['replace'] ?? []) === []) {
            throw new RuntimeException(
                'Initial XE plugin installation did not produce any installed plugins. '
                .'Check composer merge-plugin, allow-plugins, repository access, and composer.lock state.',
            );
        }
        $writer->write(true);
    }

    /**
     * Handle the post-autoload-dump Composer event.
     *
     * @param  Event  $event  composer event object
     * @return void
     */
    public static function postAutoloadDump(Event $event)
    {
        $loader = require_once $event->getComposer()->getConfig()->get('vendor-dir').'/autoload.php';

        // Composer CLI와 충돌하지 않도록 새로 불러온 오토로더만 뒤로 보낸다.
        if ($loader instanceof ClassLoader) {
            $loader->unregister();
            $loader->register(false);
        }

        static::clearCompiled();
    }

    /**
     * composer 실행중 post-install-cmd, post-update-cmd 이벤트가 발생할 경우 실행된다.
     * composer.plugins.json 파일을 현재 XE 상태에 맞춰 갱신한다.
     *
     * @return void
     *
     * @deprecated since 3.0.1
     */
    protected static function wrapUp()
    {
    }

    /**
     * Clear the cached bootstrapping files.
     *
     * @return void
     */
    protected static function clearCompiled()
    {
        if (defined('__RUN_IN_ARTISAN__')) {
            $application = Application::getInstance();
        } else {
            $application = new Application(getcwd());
            (new \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables)->bootstrap($application);
        }

        $routesPath = $application->getCachedRoutesPath();
        if (file_exists($routesPath) && ! @unlink($routesPath)) {
            clearstatcache(true, $routesPath);
            if (file_exists($routesPath)) {
                throw new RuntimeException("Failed to remove the stale route cache at [{$routesPath}].");
            }
        }

        if (file_exists($packagesPath = $application->getCachedPackagesPath())) {
            @unlink($packagesPath);
        }

        if (file_exists($servicesPath = $application->getCachedServicesPath())) {
            @unlink($servicesPath);
        }

        if (file_exists($pluginsPath = $application->getCachedPluginsPath())) {
            @unlink($pluginsPath);
        }

        if (is_dir($proxiesPath = $application->proxiesPath())) {
            $items = new FilesystemIterator($proxiesPath, FilesystemIterator::SKIP_DOTS);

            foreach ($items as $item) {
                if ($item->isFile()) {
                    @unlink($item->getPathname());
                }
            }
        }
    }

    /**
     * ComposerFileWriter 인스턴스를 생성한다.
     *
     * @return ComposerFileWriter
     */
    protected static function getWriter()
    {
        // 같은 프로세스에서 Composer를 다시 실행해도 현재 설정을 읽는다.
        $reader = new MetaFileReader(static::$composerFile);
        $scanner = new PluginScanner($reader, static::$pluginsDir, '');

        return new ComposerFileWriter(static::$pluginComposerFile, $scanner);
    }

    /**
     * delete Directory
     *
     * @param  string  $directory  directory
     * @param  bool  $preserve  preserve
     *
     * @return bool
     *
     * @deprecated since 3.0.1
     */
    protected static function deleteDirectory($directory, $preserve = false)
    {
        return true;
    }

    private static function shouldSeedPluginRequirements(): bool
    {
        if (! file_exists(static::$pluginComposerFile)) {
            return true;
        }
        if (file_exists('storage/app/installed') || is_dir(static::$pluginsDir)) {
            return false;
        }
        $data = json_decode(file_get_contents(static::$pluginComposerFile), true);

        return is_array($data) && ($data['require'] ?? null) === [];
    }

    private static function verifyMergedRequirements(Event $event): void
    {
        $composer = $event->getComposer();
        $root = $composer->getPackage();
        $file = Factory::getComposerFile();

        // 첫 설치에서 merge-plugin은 별도 Composer로 업데이트하고 실패 시 잠금 파일만 복원한다.
        // 바깥 Composer의 메모리에는 병합 전 정보가 남아 있으므로 디스크에서 다시 읽는다.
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

            if (! $packages->findPackagesWithReplacersAndProviders($name, $requirement->getConstraint())) {
                $missing[] = $name.' ('.$requirement->getPrettyConstraint().')';
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Composer merge failed: the lock file does not satisfy '.implode(', ', $missing).'. '.
                'Check storage/app/composer.plugins.json, composer.user.json and the package sources in privates/.',
            );
        }
    }
}
