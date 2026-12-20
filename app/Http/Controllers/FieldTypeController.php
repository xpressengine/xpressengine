<?php

/**
 * Class FieldTypeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Http\Request;

/**
 * Class FieldTypeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FieldTypeController extends Controller
{
    public function storeCategory(Request $request, CategoryHandler $categoryHandler)
    {
        $this->validate($request, ['categoryName' => 'required']);

        $category = $categoryHandler->createCate([
            'name' => $request->input('categoryName'),
        ]);

        return XePresenter::makeApi(
            $category->getAttributes(),
        );
    }
}
