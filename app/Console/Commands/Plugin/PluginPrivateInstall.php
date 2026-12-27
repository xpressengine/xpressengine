<?php

/**
 * Class PluginPrivateInstall
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Throwable;
use Xpressengine\Foundation\Operator;

/**
 * Class PluginPrivateInstall
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:private_install {name : The name of the plugin}')]
#[Description('Install the plugin in the private folder.')]
final class PluginPrivateInstall extends PluginOperationCommand
{
    protected const string OPERATION_TYPE = Operator::TYPE_PRIVATE;

    protected const bool CHECK_PLUGIN_REPOSITORY = true;

    /**
     * @throws Throwable
     */
    public function handle(): int
    {
        $name = $this->resolvePrivatePluginNameInput();

        $this->startPrivate(fn () => $this->installPrivatePluginPackage($name));

        return self::SUCCESS;
    }
}
