<?php

/**
 * Class XeMenu
 *
 * @category    Menu
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\Repositories\MenuItemRepository;
use Xpressengine\Menu\Repositories\MenuRepository;

/**
 * Class XeMenu
 *
 * 메뉴(Menu) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static mixed permissionManager() 메뉴 권한 관리자 반환
 * @method static mixed configManager() 메뉴 설정 관리자 반환
 * @method static MenuRepository menus() 메뉴 저장소 반환
 * @method static MenuItemRepository items() 메뉴 아이템 저장소 반환
 *
 * @mixin MenuHandler
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeMenu extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return MenuHandler::class;
    }
}
