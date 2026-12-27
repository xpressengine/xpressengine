<?php

/**
 * Class UserProfileToggleMenu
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

use Xpressengine\ToggleMenu\Enums\ToggleMenuActionType;

/**
 * Class UserProfileToggleMenu
 *
 * 회원 프로필 화면으로 이동하는 사용자 토글 메뉴 항목이다.
 *
 * - 현재 토글 메뉴 문맥의 식별자를 사용자 프로필 라우트에 연결한다.
 * - 별도 권한 제약 없이 프로필 이동 링크를 노출한다.
 *
 * @category    ToggleMenus
 * @package     App\ToggleMenus\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserProfileToggleMenu extends UserToggleMenu
{
    /**
     * 토글 메뉴 컴포넌트 식별자다.
     */
    protected static $id = 'user/toggleMenu/xpressengine@profile';

    /**
     * 플러그인 레지스트리에 노출할 컴포넌트 메타 정보다.
     *
     * @var array<string, string>
     */
    protected static $componentInfo = [
        'name' => '프로필',
        'description' => '회원의 프로필 페이지로 이동합니다.',
    ];

    /**
     * 토글 메뉴 목록에 노출할 사용자 표시명을 반환한다.
     */
    public function getText(): string
    {
        return '프로필보기';
    }

    /**
     * 이 항목이 프로필 페이지 링크로 동작함을 선언한다.
     */
    public function getType(): string
    {
        return ToggleMenuActionType::Link->value;
    }

    /**
     * 현재 식별자를 사용자 프로필 라우트 파라미터로 전달한다.
     */
    public function getAction(): string
    {
        return route('user.profile', $this->identifier);
    }

    /**
     * 별도 선행 스크립트가 필요 없는 정적 링크 항목이다.
     */
    public function getScript(): ?string
    {
        return null;
    }
}
