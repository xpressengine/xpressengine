<?php

/**
 * Class XeInterception
 *
 * @category    Interception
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
use Xpressengine\Interception\Advisor\Advisor;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Values\AdvisorName;
use Xpressengine\Interception\Values\ClassName;
use Xpressengine\Interception\Values\PointCut;

/**
 * Class XeInterception
 *
 * 인터셉션(Interception) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 * AOP(Aspect-Oriented Programming) 프록시 생성 및 관리를 담당합니다.
 *
 * @method static AdvisorRegistry getAdvisorCollection()
 * @method static Advisor addAdvisor(PointCut|string|array $pointCut, AdvisorName|string|array $advisorInfo, Closure $advice) Advisor 등록
 * @method static void removeAdvisorByName(AdvisorName|string $advisorName) 이름으로 Advisor 제거
 * @method static void removeAdvisorByPointcut(PointCut|string $pointcut) Pointcut으로 Advisor 제거
 * @method static string proxy(ClassName|string $targetClass, ?string $alias = null) 타겟 클래스에 대한 프록시 클래스 생성
 * @method static array<string, string> getProxyList() 생성된 proxy class 리스트 반환
 * @method static void clearProxies() 기생성된 Proxy 파일 모두 삭제
 *
 * @see InterceptionHandler
 *
 * @category    Interception
 * @package     Xpressengine\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeInterception extends Facade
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
        return InterceptionHandler::class;
    }
}
