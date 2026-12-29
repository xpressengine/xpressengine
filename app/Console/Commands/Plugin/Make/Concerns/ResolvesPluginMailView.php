<?php

/**
 * Trait ResolvesPluginMailView
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin\Make\Concerns;

/**
 * Trait ResolvesPluginMailView
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ResolvesPluginMailView
{
    protected function getView()
    {
        $view = parent::getView();
        $plugin = $this->resolvePluginEntity();

        // Validate before the class is written, not only when writing its view.
        $this->pluginMakeContext->viewPath($plugin, $view);

        return $plugin->getId().'::'.$view;
    }

    protected function viewPath($path = '')
    {
        $plugin = $this->resolvePluginEntity();
        // Laravel passes getView() with dots expanded and a Blade suffix.
        $view = substr($path, strlen($plugin->getId().'::'), -strlen('.blade.php'));

        return $this->pluginMakeContext->viewPath($plugin, $view);
    }
}
