<?php

/**
 * Class FieldTypeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Http\Requests\FieldType\StoreCategoryRequest;
use Xpressengine\Category\CategoryHandler;

/**
 * Class FieldTypeController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FieldTypeController extends Controller
{
    public function storeCategory(StoreCategoryRequest $request, CategoryHandler $categoryHandler)
    {
        $category = $categoryHandler->createCate([
            'name' => $request->categoryName(),
        ]);

        return XePresenter::makeApi(
            $category->getAttributes(),
        );
    }
}
