<?php

/**
 * Trait ModeCheckTrait
 *
 * @category    Bootstrap
 * @package     App
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App;

use App\Providers\SafeModeServiceProvider;
use Illuminate\Support\Str;

/**
 * Trait ModeCheckTrait
 *
 * @category    Bootstrap
 * @package     App
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ModeCheckTrait
{
    /**
     * Add event listener if the application is safe mode.
     *
     * @return void
     */
    protected function checkSafeMode()
    {
        app('events')->listen(
            'bootstrapped: App\Bootstrappers\LoadConfiguration',
            function ($app) {
                $config = $app['config'];
                $request = $app['request'];

                $safeModePrefix = $config['xe.routing.safeModePrefix'];

                if ($request->segment(1) == $safeModePrefix) {
                    $providers = $config['app.providers'];
                    $providers = array_filter($providers, function ($p) {
                        return Str::startsWith($p, 'Illuminate\\');
                    });

                    $providers[] = SafeModeServiceProvider::class;

                    $config->set('app.providers', $providers);
                }
            },
        );
    }
}
