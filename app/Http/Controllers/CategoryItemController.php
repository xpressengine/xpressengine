<?php

/**
 * Class CategoryItemController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryItemController extends Controller
{
    /**
     * @var CategoryHandler
     */
    private $categoryHandler;

    /**
     * CategoryItemController constructor.
     * @param CategoryHandler $categoryHandler
     */
    public function __construct(CategoryHandler $categoryHandler)
    {
        $this->categoryHandler = $categoryHandler;
    }

    /**
     * Get children of an item.
     *
     * @param int $id identifier
     * @return Presentable
     * @throws BindingResolutionException
     */
    public function getChildren(CategoryItemChildrenRequest $request, Translator $translator, int $id)
    {
        $lang = $request->validated('lang');

        $item = $this->categoryHandler->items()->findOrFail($id);
        $children = $item->getChildren();

        if (in_array($lang, $translator->getLocales(), true) === true) {
            $translator->setLocale($lang);
        }

        foreach ($children as $child) {
            $child->readableWord = xe_trans($child->word);
            $child->readableDescription = xe_trans($child->description);
        }

        return XePresenter::makeApi($children->toArray());
    }
}
