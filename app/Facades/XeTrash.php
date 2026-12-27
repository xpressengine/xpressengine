<?php

/**
 * Class XeTrash
 *
 * @category    Trash
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Closure;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Trash\TrashManager;

/**
 * Class XeTrash
 *
 * 휴지통(Trash) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static void register(string $className) 휴지통 등록
 * @method static array<int, string> gets() 전체 휴지통 반환
 * @method static string get(string $name) 휴지통 반환
 * @method static array<string, string> bins() 휴지통 이름 반환 (이름 => 클래스명)
 * @method static void clean(array<string> $bins = [], Closure|null $callback = null) 휴지통 비우기
 *
 * @see TrashManager
 *
 * @category    Trash
 * @package     Xpressengine\Trash
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeTrash extends Facade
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
        return TrashManager::class;
    }
}
