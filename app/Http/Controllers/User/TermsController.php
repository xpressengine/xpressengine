<?php

/**
 * Class TermsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\User;

use App\Facades\XePresenter;
use App\Facades\XeTheme;
use App\Http\Controllers\Controller;
use Xpressengine\Presenter\Presentable;
use Xpressengine\User\TermsHandler;

/**
 * Class TermsController
 *
 * @category    Controllers
 * @package     App\Http\Controllers\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TermsController extends Controller
{
    /**
     * UserController constructor.
     */
    public function __construct()
    {
        XeTheme::selectSiteTheme();
    }

    /**
     * Show terms.
     *
     * @param string $id identifier
     *
     * @return Presentable
     */
    public function index($id)
    {
        if (! $term = app(TermsHandler::class)->find($id)) {
            abort(404);
        }

        return XePresenter::make('terms.index', ['term' => $term]);
    }
}
