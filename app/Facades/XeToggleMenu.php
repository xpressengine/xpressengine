<?php

/**
 * Class XeToggleMenu
 *
 * @category    ToggleMenu
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu;
use Xpressengine\ToggleMenu\ToggleMenuHandler;

/**
 * Class XeToggleMenu
 *
 * 토글 메뉴(ToggleMenu) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static AbstractToggleMenu[] getItems(string $targetType, ?string $instanceId = null, string|int|null $identifier = null)
 * @method static string getConfigKey(string $targetType, ?string $instanceId)
 * @method static ConfigEntity setActivates(string $targetType, ?string $instanceId = null, array $itemKeys = []) 메뉴 활성화 설정 저장
 * @method static bool isInherit(string $targetType, ?string $instanceId) 상속 모드 확인
 * @method static array getActivated(string $targetType, ?string $instanceId = null) 활성화된 메뉴 클래스 목록 조회
 * @method static array getDeactivated(string $targetType, ?string $instanceId = null) 비활성화된 메뉴 클래스 목록 조회
 *
 * @see ToggleMenuHandler
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeToggleMenu extends Facade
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
        return ToggleMenuHandler::class;
    }
}
