<?php

/**
 * Class DefaultSkin
 *
 * @category    FieldSkins
 * @package     App\FieldSkins\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\FieldSkins\Category;

use Illuminate\View\View;
use Xpressengine\Category\Models\Category;
use Xpressengine\Category\Models\CategoryItem;
use Xpressengine\DynamicField\AbstractSkin;

/**
 * Class DefaultSkin
 *
 * @category    FieldSkins
 * @package     App\FieldSkins\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DefaultSkin extends AbstractSkin
{
    protected static $id = 'fieldType/xpressengine@Category/fieldSkin/xpressengine@default';

    /**
     * get name of skin
     *
     * @return string
     */
    public function name()
    {
        return 'Category default';
    }

    /**
     * get view file directory path
     *
     * @return string
     */
    public function getPath()
    {
        return 'dynamicField/category/default';
    }

    /**
     * 다이나믹필스 생성할 때 스킨 설정에 적용될 rule 반환
     *
     * @return array
     */
    public function getSettingsRules()
    {
        return [];
    }

    /**
     * 등록 form 에 추가될 html 코드 반환
     * return html tag string
     *
     * @param array $args parameters
     *
     * @return View
     */
    public function create(array $args)
    {
        $this->setCategoryId();

        $this->addMergeData(['items' => $this->getCategoryItems()]);

        return parent::create($args);
    }

    /**
     * 수정 form 에 추가될 html 코드 반환
     * return html tag string
     *
     * @param array $args parameters
     *
     * @return View
     */
    public function edit(array $args)
    {
        $this->setCategoryId();

        $this->addMergeData(['items' => $this->getCategoryItems()]);

        return parent::edit($args);
    }

    /**
     * 조회할 때 사용 될 html 코드 반환
     * return html tag string
     *
     * @param array $args arguments
     *
     * @return View
     */
    public function show(array $args)
    {
        $this->setCategoryId();

        $items = $this->getCategoryItems();
        $selectedCategoryItemId = $args[$this->config->get('id').'_item_id'];
        $selectedItemText = '';

        foreach ($items as $item) {
            if ($item['value'] == $selectedCategoryItemId) {
                $selectedItemText = $item['text'];
            }
        }

        $this->addMergeData(['selectedItemText' => $selectedItemText]);

        return parent::show($args);
    }

    /**
     * 리스트에서 검색할 때 검색 form 에 사용될 html 코드 반환
     * return html tag string
     *
     * @param array $args arguments
     *
     * @return string
     */
    public function search(array $args)
    {
        $this->setCategoryId();

        $this->addMergeData(['items' => $this->getCategoryItems()]);

        return parent::search($args);
    }

    /**
     * Returns output for field
     *
     * @param string $name field name
     * @param array $args arguments
     *
     * @return null|string
     */
    public function output($name, array $args)
    {
        $key = $name.'_item_id';

        if (isset($args[$key]) === false || $args[$key] == '') {
            return null;
        }

        return CategoryItem::find($args[$key])->word;
    }

    /**
     * 카테고리 ID를 config에 공통된 이름으로 설정
     *
     * @return void
     */
    private function setCategoryId()
    {
        if ($this->config->get('category_id') == null && $this->config->get('categoryId') != null) {
            $this->config->set('category_id', $this->config->get('categoryId'));
        }
    }

    /**
     * 확장필드에 지정된 Category를 가져옴
     *
     * @return array
     */
    private function getCategoryItems()
    {
        $items = [];
        $categoryItems = Category::query()->whereKey($this->config->get('category_id'))->firstOrFail()->items;

        foreach ($categoryItems as $categoryItem) {
            $items[] = [
                'value' => $categoryItem->id,
                'text' => $categoryItem->word,
            ];
        }

        return $items;
    }
}
