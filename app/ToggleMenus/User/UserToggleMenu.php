<?php

/**
 * Class UserToggleMenu
 *
 * @category    ToggleMenus
 * @package     App\ToggleMenus\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\ToggleMenus\User;

use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu as BaseToggleMenu;

/**
 * Class UserToggleMenu
 *
 * 사용자 도메인 토글 메뉴 구현체가 공유하는 얇은 어댑터다.
 *
 * - 코어 토글 메뉴 계약을 사용자 영역 네임스페이스에서 재노출한다.
 * - 레거시 UI가 기대하는 `getName()`, `getDescription()` 정적 접근을 유지한다.
 *
 * @category    ToggleMenus
 * @package     App\ToggleMenus\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class UserToggleMenu extends BaseToggleMenu
{
    /**
     * 컴포넌트 메타 정보에서 사용자 영역 토글 메뉴 표시명을 반환한다.
     */
    public static function getName(): string
    {
        return parent::getTitle();
    }

    /**
     * 컴포넌트 메타 정보에서 사용자 영역 토글 메뉴 설명을 반환한다.
     */
    public static function getDescription(): string
    {
        return parent::getDescription();
    }
}
