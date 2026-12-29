<?php

/**
 * Class ToggleMenuComponent
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Consts;

use Xpressengine\Plugin\PluginRegister;

/**
 * Class ToggleMenuComponent
 *
 * ToggleMenu 도메인이 공유하는 컴포넌트 타입 식별자를 정의한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\ToggleMenu\Stores\ToggleMenuComponentStore
 * @see \Xpressengine\ToggleMenu\Stores\ToggleMenuConfigStore
 */
final class ToggleMenuComponent
{
    /**
     * PluginRegister와 설정 저장소가 공통으로 사용하는 ToggleMenu 컴포넌트 타입 식별자다.
     *
     * 예:
     * - 등록소 key suffix: `board/toggleMenu`
     * - 설정 key prefix: `toggleMenu@board.notice`
     */
    public const string TYPE = 'toggleMenu';

    /**
     * 상수 전용 유틸리티 클래스이므로 인스턴스화를 막는다.
     */
    private function __construct()
    {
    }

    /**
     * ToggleMenu 컴포넌트 id에서 토글이 연결되는 대상 타입을 추출한다.
     *
     * 예: `user/toggleMenu/xpressengine@manage` -> `user`
     */
    public static function extractTargetType(string $componentId): string
    {
        // 예: `user/toggleMenu/xpressengine@manage`에서 대상 타입과 나머지를 나누는 구분자는 `'/toggleMenu/'`다.
        $delimiter = PluginRegister::KEY_DELIMITER.self::TYPE.PluginRegister::KEY_DELIMITER;

        return explode($delimiter, $componentId, 2)[0];
    }
}
