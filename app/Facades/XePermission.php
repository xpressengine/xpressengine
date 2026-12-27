<?php

/**
 * Class XePermission
 *
 * @category    Facades
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;

/**
 * Class XePermission
 *
 * 권한(Permission) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static Permission|null get(string $name, ?string $siteKey = null) 권한 조회
 * @method static Collection getManyWithNames(array $names, ?string $siteKey = null) 여러 권한 조회
 * @method static Permission getOrNew(string $name, ?string $siteKey = null) 권한 조회 또는 생성
 * @method static Permission register(string $name, Grant $grant, ?string $siteKey = null) 권한 등록 또는 수정
 * @method static void destroy(string $name, ?string $siteKey = null) 권한 삭제
 * @method static void move(Permission $permission, ?string $to = null) 권한 계층 이동
 * @method static Permission newItem() 빈 권한 인스턴스 생성
 *
 * @see PermissionHandler
 *
 * @category    Facades
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XePermission extends Facade
{
    /**
     * 서비스 컨테이너에서 제공할 객체의 바인딩 이름을 반환합니다.
     *
     * @noinspection PhpMissingParentCallCommonInspection
     */
    protected static function getFacadeAccessor(): string
    {
        return PermissionHandler::class;
    }
}
