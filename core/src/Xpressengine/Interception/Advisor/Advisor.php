<?php

/**
 * Class Advisor
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Advisor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Advisor;

use Closure;
use Xpressengine\Interception\Values\AdvisorName;
use Xpressengine\Interception\Values\PointCut;

/**
 * Class Advisor
 *
 * Interception 체인에 등록되는 advisor 정의를 보관한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Advisor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class Advisor
{
    /**
     * @param array<int, PointCut|string> $pointCuts
     */
    public function __construct(
        public AdvisorName|string $name,
        public array $pointCuts,
        public Closure $advice,
    ) {
    }

    /**
     * Advisor 식별자를 반환한다.
     */
    public function getName(): AdvisorName|string
    {
        return $this->name;
    }

    /**
     * 프록시 체인에서 실행할 advice 클로저를 반환한다.
     */
    public function getAdvice(): Closure
    {
        return $this->advice;
    }
}
