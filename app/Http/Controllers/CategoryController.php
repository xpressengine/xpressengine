<?php

/**
 * Class CategoryController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XeCategory;
use App\Facades\XeLang;
use App\Facades\XePresenter;
use App\Http\Requests\Category\CategoryChildrenRequest;
use App\Http\Requests\Category\DestroyCategoryItemRequest;
use App\Http\Requests\Category\MoveCategoryItemRequest;
use App\Http\Requests\Category\StoreCategoryItemRequest;
use App\Http\Requests\Category\UpdateCategoryItemRequest;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;
use Xpressengine\Category\Models\Category;
use Xpressengine\Category\Models\CategoryItem;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Support\Caster;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

/**
 * Class CategoryController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryController extends Controller
{
    /**
     * List of categories.
     *
     * @return Presentable
     */
    public function index()
    {
        $categories = XeCategory::cates()->all();

        return XePresenter::make('category.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show category.
     *
     * @param string $id identifier
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     */
    public function show($id)
    {
        $category = XeCategory::cates()->find($id);

        if ($category === null) {
            throw new InvalidArgumentHttpException;
        }

        return XePresenter::make('category.show', [
            'category' => $category,
        ]);
    }

    /**
     * Store an item in the category.
     *
     * @param string $id identifier
     *
     * @return Presentable
     *
     * @throws Throwable If the transaction fails.
     */
    public function storeItem(StoreCategoryItemRequest $request, $id)
    {
        /** @var Category $category */
        $category = XeCategory::cates()->find($id);

        // Category extensions and the language editor supply additional, variable keys.
        $attributes = $request->validated() + $request->all();

        DB::beginTransaction();

        try {
            $item = XeCategory::createItem($category, $attributes);
        } catch (Exception $e) {
            DB::rollBack();

            throw $e;
        }
        DB::commit();

        $multiLang = XeLang::getPreprocessorValues(
            $attributes,
            session()->get('locale'),
        );

        $item->setAttribute(
            'readableWord',
            $multiLang['word'],
        );

        return XePresenter::makeApi(
            $item->toArray(),
        );
    }

    /**
     * Update an item in the category.
     *
     * @return Presentable
     *
     * @throws \Illuminate\Container\EntryNotFoundException
     * @throws \Illuminate\Contracts\Container\CircularDependencyException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function updateItem(UpdateCategoryItemRequest $request, string $id)
    {
        /** @var CategoryItem|null $item */
        $item = XeCategory::items()->find($request->itemId());

        if (! $item || $item->category->id !== Caster::cast($id)) {
            throw new InvalidArgumentHttpException;
        }

        $attributes = $request->validated() + $request->all();

        XeCategory::updateItem(
            $item,
            $attributes,
        );

        $multiLang = XeLang::getPreprocessorValues(
            $attributes,
            session()->get('locale'),
        );

        $item->setAttribute(
            'readableWord',
            $multiLang['word'],
        );

        return XePresenter::makeApi($item->toArray());
    }

    /**
     * Delete an item from the category.
     *
     * @param string $id identifier
     * @param bool $force 하위카테고리 삭제 유무(true=>하위카테고리까지 삭제)
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     * @throws Throwable If the transaction fails.
     */
    public function destroyItem(DestroyCategoryItemRequest $request, $id, $force = false)
    {
        /** @var CategoryItem|null $item */
        $item = XeCategory::items()->find($request->itemId());

        if (! $item || $item->category->id !== Caster::cast($id)) {
            throw new InvalidArgumentHttpException;
        }

        DB::beginTransaction();

        try {
            XeCategory::deleteItem($item, $force);
        } catch (Exception $e) {
            DB::rollBack();

            throw $e;
        }
        DB::commit();

        return XePresenter::makeApi([]);
    }

    /**
     * Move item to another position.
     *
     * @throws InvalidArgumentHttpException
     * @throws Throwable If the transaction fails.
     */
    public function moveItem(MoveCategoryItemRequest $request, string $id)
    {
        /** @var CategoryItem|null $item */
        $item = XeCategory::items()->find(
            $request->itemId(),
        );

        if (! $item || $item->category->id !== Caster::cast($id)) {
            throw new InvalidArgumentHttpException;
        }

        $parent = XeCategory::items()->find(
            $request->parentId(),
        );

        DB::beginTransaction();

        try {
            $item = XeCategory::moveTo($item, $parent);

            XeCategory::setOrder($item, $request->ordering());
        } catch (Exception $e) {
            DB::rollBack();

            throw $e;
        }

        DB::commit();
    }

    /**
     * Get the children of an item.
     *
     * @return Presentable
     *
     * @throws InvalidArgumentHttpException
     */
    public function children(CategoryChildrenRequest $request, string $id)
    {
        $itemId = $request->itemId();

        if ($itemId === null) {
            $children = XeCategory::cates()->find($id)->getProgenitors();
        } else {
            /** @var CategoryItem|null $item */
            $item = XeCategory::items()->find($itemId);

            if (! $item || $item->category->id !== Caster::cast($id)) {
                throw new InvalidArgumentHttpException;
            }

            $children = $item->getChildren();
        }

        foreach ($children as $child) {
            $child->setAttribute('readableWord', $child->getAttribute('word'));
        }

        return XePresenter::makeApi(
            $children->toArray(),
        );
    }
}
