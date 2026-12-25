<?php

/**
 * Class LoggerDetailStrategy
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Strategies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Resolvers\Strategies;

use Illuminate\Contracts\Container\BindingResolutionException;
use Stringable;
use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Stores\LoggerStore;

/**
 * Class LoggerDetailStrategy
 *
 * logger 타입 식별자를 기준으로 상세 렌더링을 위임하는 기본 전략.
 *
 * @category    Log
 * @package     Xpressengine\Log\Resolvers\Strategies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class LoggerDetailStrategy implements LogDetailResolveStrategy
{
    /**
     * logger 식별자 기반 해석에 필요한 조회 스토어를 주입한다.
     */
    public function __construct(
        private LoggerStore $loggerStore,
    ) {
    }

    /**
     * type 필드가 비어 있지 않은 문자열/문자열화 가능한 값이면 처리 대상으로 본다.
     */
    public function supports(Log $log): bool
    {
        $type = $log->getAttribute('type');

        return (is_scalar($type) || $type instanceof Stringable) && (string) $type !== '';
    }

    /**
     * type에 매핑된 logger를 조회해 상세 렌더링 결과를 반환한다.
     *
     * - 유효한 type 또는 매핑 logger가 없으면 null을 반환한다.
     *
     * @throws BindingResolutionException
     */
    public function resolve(Log $log): ?string
    {
        $type = $log->getAttribute('type');

        if (! is_scalar($type) && ! $type instanceof Stringable) {
            return null;
        }

        $normalizedType = (string) $type;

        if ($normalizedType === '') {
            return null;
        }

        $resolvedLogger = $this->loggerStore->resolveLogger(
            $normalizedType,
        );

        return $resolvedLogger?->renderDetail($log);
    }
}
