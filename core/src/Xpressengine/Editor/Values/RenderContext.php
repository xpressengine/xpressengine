<?php

/**
 * Class RenderContext
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Values;

/**
 * Class RenderContext
 *
 * Editor 렌더링에 필요한 요청 문맥을 하나의 값으로 전달한다.
 *
 * - 기존 public API의 인자 구조는 유지하면서 내부 전달 경계를 단순화한다.
 * - 첨부 대상과 대표 파일 식별자의 빈 문자열 처리를 한 곳에 모은다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderContext
{
    /**
     * @param array<string, mixed>|false $arguments
     */
    private function __construct(
        public array|false $arguments,
        public ?string $targetId,
        public ?string $coverId,
    ) {
    }

    /**
     * public 생성자 대신 명명된 factory로 렌더링 문맥 생성을 고정한다.
     *
     * @param array<string, mixed>|false $arguments
     */
    public static function make(
        array|false $arguments,
        ?string $targetId = null,
        ?string $coverId = null,
    ): self {
        return new self(
            arguments: $arguments,
            targetId: self::normalizeIdentifier($targetId),
            coverId: self::normalizeIdentifier($coverId),
        );
    }

    /**
     * 첨부 파일 조회가 필요한 대상 식별자가 있는지 확인한다.
     */
    public function hasTarget(): bool
    {
        return $this->targetId !== null;
    }

    /**
     * 대표 파일 설정이 필요한 식별자가 있는지 확인한다.
     */
    public function hasCover(): bool
    {
        return $this->coverId !== null;
    }

    /**
     * 빈 문자열은 미지정과 같은 의미로 취급해 호출부의 조건 분기를 단순화한다.
     */
    private static function normalizeIdentifier(?string $identifier): ?string
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        return $identifier;
    }
}
