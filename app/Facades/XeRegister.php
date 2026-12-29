<?php

/**
 * Class XeRegister
 *
 * @category    Register
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Register\Container;

/**
 * Class XeRegister
 *
 * 레지스터(Register) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 * 플러그인 컴포넌트 등록 및 관리를 담당합니다.
 * 플러그인이 제공하는 각종 컴포넌트(스킨, 테마, 위젯 등)의 등록 정보를 관리합니다.
 *
 * @method static bool has(string $key) 키 존재 여부 확인
 * @method static mixed get(string $key, mixed $default = null) 키에 해당하는 값 조회
 * @method static void set(array|string $key, mixed $value = null) 값 설정
 * @method static void add(string $key, mixed $value) 값 추가 (기존 값이 없을 경우만)
 * @method static void prepend(string $key, mixed $value) 배열의 앞부분에 값 추가
 * @method static void push(string $key, mixed $id, mixed $value = null) 배열의 끝부분에 값 추가
 * @method static array all() 등록된 모든 아이템 조회
 *
 * @see Container
 *
 * @category    Register
 * @package     Xpressengine\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeRegister extends Facade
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
        return Container::class;
    }
}
