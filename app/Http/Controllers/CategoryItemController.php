<?php

/**
 * Class CategoryItemController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Category\CategoryItemChildrenRequest;
use Illuminate\Contracts\Container\BindingResolutionException;
use XePresenter;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Translation\Translator;

/**
 * Class CategoryItemController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryItemController extends Controller
{
    public function __construct(private readonly CategoryHandler $categoryHandler)
    {
    }

    /**
     * Get children of an item.
     *
     * @param int $id identifier
     *
     * @return Presentable
     *
     * @throws BindingResolutionException
     */
    public function getChildren(CategoryItemChildrenRequest $request, Translator $translator, int $id)
    {
        $lang = $request->language();

        $item = $this->categoryHandler->items()->findOrFail($id);
        $children = $item->getChildren();

        if (in_array($lang, $translator->getLocales(), true) === true) {
            $translator->setLocale($lang);
        }

        foreach ($children as $child) {
            $child->setAttribute('readableWord', $child->getAttribute('word'));
            $child->setAttribute('readableDescription', $child->getAttribute('description'));
        }

        return XePresenter::makeApi($children->toArray());
    }
}
