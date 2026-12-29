<?php

/**
 * Class UIObjectAttributeBag
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Blade
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Blade;

use Illuminate\View\ComponentSlot;
use Stringable;

/**
 * Class UIObjectAttributeBag
 *
 * Blade component 속성을 UIObject 호출 인자 배열로 정규화한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Blade
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectAttributeBag
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        private array $attributes = [],
    ) {
    }

    /**
     * Blade attribute bag과 slot 내용을 UIObject payload로 변환한다.
     *
     * @return array<string, mixed>
     */
    public function toArguments(ComponentSlot|string|Stringable|null $slot = null): array
    {
        $arguments = $this->normalizeAttributes(
            $this->attributes,
        );

        $slotValue = $this->normalizeSlot(
            $slot,
        );

        if ($slotValue === '') {
            return $arguments;
        }

        $arguments['slot'] ??= $slotValue;
        $arguments['content'] ??= $slotValue;

        return $arguments;
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes): array
    {
        $normalized = [];

        foreach ($attributes as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }

            if ($value === true) {
                $normalized[$key] = $key;

                continue;
            }

            $normalized[$key] = $value instanceof Stringable
                ? (string) $value
                : $value;
        }

        return $normalized;
    }

    private function normalizeSlot(ComponentSlot|string|Stringable|null $slot): string
    {
        if ($slot === null) {
            return '';
        }

        return trim((string) $slot);
    }
}
