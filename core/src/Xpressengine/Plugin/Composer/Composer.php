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
use Composer\Plugin\CommandEvent;
use Composer\Script\Event;
use SensitiveParameter;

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
    private static string $pluginRepositoryHost = 'store.xehub.io';

    private static ?string $pluginRepositoryToken = null;

    // Composer's post-install and post-update events do not carry the command options.
    private static bool $skipPluginSync = false;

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
        $input = $commandEvent->getInput();
        self::$skipPluginSync = ($input->hasOption('dry-run') && $input->getOption('dry-run'))
            || ($input->hasOption('no-install') && $input->getOption('no-install'))
            || ($input->hasOption('download-only') && $input->getOption('download-only'));

        if (self::$skipPluginSync || ! in_array($command, ['install', 'update'], true)) {
            return;
        }

        if (PluginRequirementSynchronizer::seedDefaults($command)) {
            $commandEvent->getOutput()->writeln('<info>Added bundled XE plugins to composer.plugins.json.</info>');
        }
    }

    public static function preUpdateOrInstall(Event $event): void
    {
        if (self::$pluginRepositoryToken !== null) {
            $event->getIO()->setAuthentication(
                self::$pluginRepositoryHost,
                self::$pluginRepositoryToken,
            );
        }
    }

    public static function postUpdateOrInstall(Event $event): void
    {
        MergedRequirementValidator::validate($event);

        if (! self::$skipPluginSync) {
            PluginRequirementSynchronizer::syncInstalled();
        }
    }

    public static function postAutoloadDump(Event $event): void
    {
        $loader = require_once $event->getComposer()->getConfig()->get('vendor-dir').'/autoload.php';

        // Keep the running Composer CLI's dependencies ahead of the newly installed ones.
        if ($loader instanceof ClassLoader) {
            $loader->unregister();
            $loader->register(false);
        }

        BootstrapCacheCleaner::clear();
    }
}
