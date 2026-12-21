<?php

/**
 * Class AsyncExpose
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Closure;
use Symfony\Component\HttpFoundation\Response;
use Xpressengine\Http\Request;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Html\Tags\JSFile;
use Xpressengine\Presenter\Html\Tags\Route;
use Xpressengine\Presenter\Html\Tags\Rule;
use Xpressengine\Presenter\Html\Tags\Translation;

/**
 * Class AsyncExpose
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AsyncExpose
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next to be called next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (($response instanceof Response) === false || $response->isClientError() === true) {
            return $response;
        }

        if ($request->wantsJson() && $request->hasHeader('X-XE-Async-Expose')) {
            $content = json_decode($response->getContent(), true);

            // assets
            $assetCss = CSSFile::getFileList();
            $assetJs = JSFile::getFileList();
            $routes = Route::getRoutes();
            $rules = Rule::getRuleList();
            $translations = Translation::getTransList();

            $assets = [];
            $_XE_ = [];

            if ($assetCss) {
                $assets['css'] = $assetCss;
            }

            if ($assetJs) {
                $assets['js'] = $assetJs;
            }

            if ($assets) {
                $_XE_['assets'] = $assets;
            }

            if ($routes) {
                $_XE_['routes'] = $routes;
            }

            if ($rules) {
                $_XE_['rules'] = $rules;
            }

            if ($translations) {
                $_XE_['translations'] = $translations;
            }

            $data = array_merge($content, ['_XE_' => $_XE_]);
            $response = response()->json($data);
        }

        return $response;
    }
}
