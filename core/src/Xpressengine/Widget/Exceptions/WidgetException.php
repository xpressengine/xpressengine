<?php

/**
 * Class WidgetException
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Exceptions;

use Throwable;
use Xpressengine\Support\Exceptions\XpressengineException;
use Xpressengine\Widget\Consts\WidgetAttribute;

/**
 * Class WidgetException
 *
 * Widget 도메인 예외의 공통 부모 타입이다.
 *
 * caller가 문자열 id만 넘겨도 XpressengineException의 메시지 치환 context가 일관되도록,
 * 문자열/배열 context를 `id` 중심 배열로 정규화해 상위 예외로 전달한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class WidgetException extends XpressengineException
{
    /**
     * Widget 예외 context를 상위 예외가 기대하는 치환 배열로 정규화한다.
     *
     * @param array<string, mixed>|string|int|null $context
     */
    public function __construct(
        array|string|int|null $context = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($this->normalizeIdContext($context), $code, $previous);
    }

    /**
     * null, scalar id, context 배열을 모두 동일한 id context 규칙으로 축소한다.
     *
     * @param array<string, mixed>|string|int|null $context
     *
     * @return array<string, mixed>
     */
    protected function normalizeIdContext(array|string|int|null $context): array
    {
        return match (true) {
            $context === null => [],
            is_array($context) => $this->normalizeArrayContext($context),
            default => (($normalizedId = $this->normalizeIdentifier($context)) !== null)
                ? [WidgetAttribute::ID => $normalizedId]
                : [],
        };
    }

    /**
     * 배열 context에 id가 포함된 경우에만 id 값을 메시지 치환 가능한 문자열로 보정한다.
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function normalizeArrayContext(array $context): array
    {
        if (! array_key_exists(WidgetAttribute::ID, $context)) {
            return $context;
        }

        $normalizedId = $this->normalizeIdentifier(
            $context[WidgetAttribute::ID],
        );

        if ($normalizedId === null) {
            unset($context[WidgetAttribute::ID]);

            return $context;
        }

        $context[WidgetAttribute::ID] = $normalizedId;

        return $context;
    }

    /**
     * 예외 context에 들어갈 id 후보를 메시지 치환 가능한 문자열로 정규화한다.
     */
    private function normalizeIdentifier(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $normalizedValue = trim((string) $value);

        return $normalizedValue !== '' ? $normalizedValue : null;
    }
}
