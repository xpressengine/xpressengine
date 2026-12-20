<?php

/**
 * Class Controller
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace App\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Xpressengine\Permission\Instance;
use Xpressengine\Support\ValidatesRequestsTrait;

/**
 * Class Controller
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequestsTrait;

    /**
     * Authorize a given action for the current user.
     *
     * @param string $ability ability name
     * @param string $instanceId instance id
     * @return Response
     * @throws AuthorizationException
     */
    public function authorizeInstance($ability, $instanceId)
    {
        return $this->authorize($ability, new Instance($instanceId));
    }
}
