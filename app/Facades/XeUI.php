<?php

/**
 * Class XeUI
 *
 * @category    UIObject
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class XeUI
 *
 * UI 객체(UIObject) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static void setAlias(string $alias, string $id) UIObject 별칭 등록
 * @method static class-string<AbstractUIObject>|null get(string $id) UIObject 클래스 조회
 * @method static array<string, class-string<AbstractUIObject>> getAll() 전체 UIObject 목록 조회
 * @method static AbstractUIObject create(string $id, array $args = []) UIObject 생성
 *
 * @see UIObjectHandler
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeUI extends Facade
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
        return UIObjectHandler::class;
    }
}
