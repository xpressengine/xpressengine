<?php

/**
 * Class PluginFiles
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Plugin\Constants;

/**
 * Class PluginFiles
 *
 * PluginFiles class.
 *
 * @category    Plugin
 * @package     Xpressengine\Plugin\Constants
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginFiles
{
    public const string ENTRY_FILE = 'plugin.php';

    public const string COMPOSER_FILE = 'composer.json';

    public const array REQUIRED_FILES = [
        self::ENTRY_FILE,
        self::COMPOSER_FILE,
    ];

    private function __construct()
    {
    }
}
