<?php

/**
 * Class EditorComponentServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Editor\Components\Textarea;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class EditorComponentServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorComponentServiceProvider extends ServiceProvider
{
    private array $components = [
        Textarea::class,
    ];

    public function register(): void
    {
        $this->app->resolving(
            abstract: PluginRegister::class,
            callback: fn (PluginRegister $pluginRegister) => $this->addComponents($pluginRegister),
        );
    }

    private function addComponents(PluginRegister $pluginRegister): void
    {
        foreach ($this->components as $component) {
            if (! class_exists($component)) {
                continue;
            }

            $pluginRegister->add($component);
        }
    }
}
