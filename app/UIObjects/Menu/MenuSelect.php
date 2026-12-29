<?php

/**
 * Class MenuSelect
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Menu;

use App\Facades\XeMenu;
use App\Facades\XeSite;
use App\UIObjects\Form\FormSelect;

/**
 * Class MenuSelect
 *
 * 메뉴 목록을 select 옵션으로 바인딩해 렌더링한다.
 *
 * - 현재 사이트의 메뉴 목록을 옵션 데이터로 정규화한다.
 * - 정규화된 args를 FormSelect로 전달해 공통 select 렌더링 계약을 그대로 사용한다.
 * - 정규화/렌더링 책임을 분리해 동작 변경 없이 유지보수성을 높인다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuSelect extends FormSelect
{
    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@menuSelect';

    /**
     * 원본 args를 받아 메뉴 옵션을 보강해 FormSelect에 전달한다.
     */
    public function __construct(array $args = [])
    {
        $preparedArgs = $this->initializeArguments($args);

        parent::__construct($preparedArgs);
    }

    /**
     * 메뉴 목록을 select options로 변환해 args에 주입한다.
     *
     * @param array<string, mixed> $args
     *
     * @return array<string, mixed>
     */
    private function initializeArguments(array $args): array
    {
        $args['options'] = $this->resolveMenuOptions();

        return $args;
    }

    /**
     * 현재 사이트 메뉴를 id/title 기반 options 배열로 정규화한다.
     *
     * @return array<string, mixed>
     */
    private function resolveMenuOptions(): array
    {
        $menus = XeMenu::menus()->fetchBySiteKey(
            XeSite::getCurrentSiteKey(),
        );

        $options = [];

        foreach ($menus as $menu) {
            $options[$menu->id] = $menu->title;
        }

        return $options;
    }
}
