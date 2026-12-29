<?php

/**
 * Class XeUser
 *
 * @category    User
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\User\Models\User;
use Xpressengine\User\Repositories\PendingEmailRepository;
use Xpressengine\User\Repositories\UserAccountRepository;
use Xpressengine\User\Repositories\UserEmailRepository;
use Xpressengine\User\Repositories\UserGroupRepository;
use Xpressengine\User\Repositories\UserRepository;
use Xpressengine\User\UserHandler;

/**
 * Class XeUser
 *
 * 회원(User) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static UserRepository users() 회원 저장소 반환
 * @method static UserAccountRepository accounts() 회원 계정 저장소 반환
 * @method static UserGroupRepository groups() 회원 그룹 저장소 반환
 * @method static UserEmailRepository emails() 회원 이메일 저장소 반환
 * @method static PendingEmailRepository pendingEmails() 승인 대기 이메일 저장소 반환
 * @method static User create(array $data) 신규 회원 생성
 * @method static User update(User $user, array $userData) 회원 정보 수정
 * @method static void setSettingsSections(string $id, array $value) 회원 설정 섹션 등록
 * @method static array getRegisterParts() 회원가입 폼 파트 조회
 * @method static bool isUseDisplayName() 표시 이름 사용 여부
 * @method static bool isUseLoginId() 로그인 ID 사용 여부
 *
 * @see UserHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeUser extends Facade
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
        return UserHandler::class;
    }
}
