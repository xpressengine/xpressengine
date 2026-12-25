<?php

/**
 * Class EditorEventServiceProvider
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

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Editor\Events\EditorCompileEvent;
use Xpressengine\Editor\Events\EditorRendering;
use Xpressengine\Editor\Listeners\ApplyEditorContentStyleListener;
use Xpressengine\Editor\Listeners\LoadEditorBundleListener;

/**
 * Class EditorEventServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorEventServiceProvider extends ServiceProvider
{
    private array $listen = [
        EditorRendering::class => [
            LoadEditorBundleListener::class,
        ],
        EditorCompileEvent::class => [
            ApplyEditorContentStyleListener::class,
        ],
    ];

    public function boot(): void
    {
        $this->registerListeners();
    }

    private function registerListeners(): void
    {
        foreach ($this->listen as $event => $listeners) {
            foreach (array_unique($listeners) as $listener) {
                Event::listen($event, $listener);
            }
        }
    }
}
