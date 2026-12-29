<?php

/**
 * Class RequestRebinding
 *
 * @category    Http
 * @package     Xpressengine\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Http;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use WeakReference;

final class RequestRebinding
{
    /**
     * @param Closure(Container, Request): void $listener
     */
    public static function listen(Application $app, Closure $listener): void
    {
        /** @var Application&Container $app */
        $current = $app->bound('request') ? WeakReference::create($app->make('request')) : null;

        // Laravel binds the same request before middleware and again before routing.
        $app->rebinding('request', static function (Container $container, Request $request) use (&$current, $listener): void {
            if ($current?->get() === $request) {
                return;
            }

            $current = WeakReference::create($request);
            $listener($container, $request);
        });
    }
}
