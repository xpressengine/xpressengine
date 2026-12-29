<?php

/**
 * Class SpotlightEntity
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use JsonSerializable;
use Stringable;
use Xpressengine\Spotlight\Exceptions\SpotlightEntityException;

/**
 * Class SpotlightEntity
 *
 * 검색 가능한 Spotlight 항목을 표현하는 불변 값 객체.
 *
 * - 검색 결과 렌더링에 필요한 식별자/표시 텍스트/이동 링크를 한 단위로 보관한다.
 * - 배열 입력 정규화와 직렬화 포맷을 고정해 Spotlight 경계의 데이터 형태를 안정화한다.
 *
 * @implements Arrayable<string, string|null>
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SpotlightEntity implements Arrayable, JsonSerializable
{
    /**
     * 정규화된 Spotlight 검색 항목 값을 생성한다.
     */
    public function __construct(
        private string $id,
        private string $title,
        private ?string $description,
        private string $link,
    ) {
    }

    /**
     * 필수 필드를 검증한 뒤 임의의 배열 입력을 Spotlight 엔티티로 변환한다.
     *
     * @param array<array-key, mixed> $inputs
     *
     * @throws SpotlightEntityException id, title, link가 누락되었거나 문자열로 정규화할 수 없을 때
     */
    public static function make(array $inputs): self
    {
        $requiredId = self::normalizeRequiredString($inputs, 'id');
        $requiredTitle = self::normalizeRequiredString($inputs, 'title');
        $normalizedDescription = self::normalizeOptionalString($inputs, 'description');
        $requiredLink = self::normalizeRequiredString($inputs, 'link');

        return new self(
            $requiredId,
            $requiredTitle,
            $normalizedDescription,
            $requiredLink,
        );
    }

    /**
     * 안정적인 Spotlight 식별자를 반환한다.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * 사용자에게 노출하는 검색 제목을 반환한다.
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * 제목 아래에 노출하는 선택 설명을 반환한다.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Spotlight 결과가 가리키는 이동 URL을 반환한다.
     */
    public function getLink(): string
    {
        return $this->link;
    }

    /**
     * 항목을 프런트엔드가 소비하는 배열 형태로 내보낸다.
     *
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'link' => $this->link,
        ];
    }

    /**
     * `toArray()`와 동일한 형태로 직렬화한다.
     *
     * @return array<string, string|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * 필수 문자열 필드를 정규화하고 검증한다.
     *
     * @param array<array-key, mixed> $inputs
     */
    private static function normalizeRequiredString(array $inputs, string $field): string
    {
        $value = Arr::get($inputs, $field);

        if ($value === null) {
            throw SpotlightEntityException::missingRequired($field);
        }

        if (! is_scalar($value) && ! $value instanceof Stringable) {
            throw SpotlightEntityException::invalidValue($field);
        }

        return (string) $value;
    }

    /**
     * 선택 문자열 필드를 정규화하고 검증한다.
     *
     * @param array<array-key, mixed> $inputs
     */
    private static function normalizeOptionalString(array $inputs, string $field): ?string
    {
        $value = Arr::get($inputs, $field);

        if ($value === null) {
            return null;
        }

        if (! is_scalar($value) && ! $value instanceof Stringable) {
            throw SpotlightEntityException::invalidDescription();
        }

        return (string) $value;
    }
}
