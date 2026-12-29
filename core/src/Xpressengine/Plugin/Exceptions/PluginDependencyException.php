<?php

/**
 * Class PluginDependencyException
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin\Exceptions;

use Xpressengine\Plugin\Dependencies\PluginDependencyMessage;
use Xpressengine\Plugin\PluginException;

/**
 * Class PluginDependencyException
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginDependencyException extends PluginException
{
    public static function activationBlocked(
        string $id,
        array $missing,
        array $inactive,
        array $updates,
    ): self {
        $message = PluginDependencyMessage::translate(
            'pluginActivationBlocked',
            'Cannot activate :plugin.',
        );

        if ($missing !== []) {
            $message .= ' '.PluginDependencyMessage::translate(
                'installRequiredPlugins',
                'Install :missing.',
            );
        }

        if ($updates !== []) {
            $message .= ' '.PluginDependencyMessage::translate(
                'updateRequiredPlugins',
                'Update :updates.',
            );
        }

        if ($inactive !== []) {
            $message .= ' '.PluginDependencyMessage::translate(
                'activateRequiredPlugins',
                'Activate :inactive.',
            );
        }

        return self::withMessage($message, [
            'plugin' => $id,
            'missing' => implode(', ', $missing),
            'inactive' => implode(', ', $inactive),
            'updates' => implode(', ', $updates),
        ]);
    }

    public static function deactivationBlocked(string $id, array $blockers): self
    {
        $message = PluginDependencyMessage::translate(
            'pluginDeactivationBlocked',
            'Cannot deactivate :plugin. Deactivate :dependent first.',
        );

        return self::withMessage($message, [
            'plugin' => $id,
            'dependent' => implode(', ', $blockers),
        ]);
    }

    public static function uninstallBlocked(string $id, array $blockers): self
    {
        $message = PluginDependencyMessage::translate(
            'pluginUninstallBlocked',
            'Cannot uninstall :plugin. Deactivate :dependent first.',
        );

        return self::withMessage($message, [
            'plugin' => $id,
            'dependent' => implode(', ', $blockers),
        ]);
    }
}
