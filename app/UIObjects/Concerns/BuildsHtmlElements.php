<?php

/**
 * Trait BuildsHtmlElements
 *
 * @category    UIObjects
 * @package     App\UIObjects\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\UIObjects\Concerns;

use Spatie\Html\Elements\Element;

/**
 * Trait BuildsHtmlElements
 *
 * Form UIObject가 HTML element를 생성하고 문자열 템플릿으로 변환하는 공통 경계를 제공한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait BuildsHtmlElements
{
    /**
     * 지정한 태그/속성으로 Element를 만들고, 필요 시 자식 노드를 붙인 element를 생성한다.
     */
    protected function htmlElement(string $tag, array $attributes = [], mixed $children = null): Element
    {
        $element = Element::withTag($tag)->attributes(
            $attributes,
        );

        if ($children !== null) {
            return $element->children($children);
        }

        return $element;
    }

    /**
     * immutable element에서 기존 class 목록을 보존하며 지정한 class만 제거한다.
     */
    protected function removeHtmlElementClass(Element $element, string $class): Element
    {
        $classAttribute = $element->getAttribute('class', '');
        $classNames = explode(' ', $classAttribute);

        // 빈 토큰과 제거 대상 class를 함께 걸러 기존 class 순서는 유지한다.
        $classes = array_filter(
            array_map(
                static function (string $existingClass) use ($class): string {
                    if ($existingClass === $class) {
                        return '';
                    }

                    return $existingClass;
                },
                $classNames,
            ),
        );

        $element = $element->forgetAttribute(
            attribute: 'class',
        );

        if ($classes === []) {
            return $element;
        }

        return $element->addClass($classes);
    }

    /**
     * UIObject가 문자열로 렌더링해야 하는 element 조각을 HTML 문자열로 변환한다.
     */
    protected function renderHtmlElement(Element $element): string
    {
        return $element->render()->toHtml();
    }
}
