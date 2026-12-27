<?php

/**
 * Class SkinTarget
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Values;

/**
 * Class SkinTarget
 *
 * target 입력을 Skin 선택 흐름에서 사용할 target과 store key 재료로 정규화한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinTarget
{
    /**
     * target segment를 SkinInstanceStore key로 결합할 때 사용하는 구분자다.
     */
    public const string INSTANCE_DELIMITER = ':';

    /**
     * @param list<string|null> $segments
     */
    private function __construct(
        private array $segments,
    ) {
    }

    /**
     * target 입력과 선택적 instance id를 Skin 선택 흐름용 값으로 정규화한다.
     *
     * @param string|array<int, string|null> $target
     */
    public static function fromTarget(array|string $target, ?string $instanceId = null): self
    {
        $segments = is_string($target) ? [$target] : array_values($target);

        if (end($segments) === null) {
            array_pop($segments);
        }

        if ($instanceId !== null) {
            $segments[] = $instanceId;
        }

        return new self($segments);
    }

    /**
     * target 입력을 SkinInstanceStore key 문자열로 바로 변환한다.
     *
     * @param string|array<int, string|null> $target
     */
    public static function buildStoreKey(array|string $target, ?string $instanceId = null): string
    {
        return self::fromTarget($target, $instanceId)->storeKey();
    }

    /**
     * PluginRegister component key 계산에 사용하는 대표 target이다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function primary(): string
    {
        return (string) ($this->segments[0] ?? '');
    }

    /**
     * SkinInstanceStore에 사용하는 target/instance 결합 key다.
     */
    public function storeKey(string $delimiter = self::INSTANCE_DELIMITER): string
    {
        return implode($delimiter, $this->segments);
    }
}
