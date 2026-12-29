<?php

/**
 * Class SeoMetadata
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo;

/**
 * Class SeoMetadata
 *
 * SEO 파이프라인이 resolver에서 renderer로 전달하는 정규화된 메타데이터 묶음이다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SeoMetadata
{
    /**
     * resolver가 계산한 SEO 필드를 renderer가 그대로 소비할 수 있도록 읽기 전용으로 고정한다.
     *
     * @param string|array<int, string>|null $keywords
     * @param array<int, array{
     *     url: string,
     *     width?: int|null,
     *     height?: int|null
     * }> $images
     */
    public function __construct(
        public ?string $type = null,
        public ?string $siteName = null,
        public ?string $browserTitle = null,
        public ?string $pageTitle = null,
        public ?string $url = null,
        public ?string $description = null,
        public string|array|null $keywords = null,
        public ?string $author = null,
        public array $images = [],
        public ?string $robots = null,
    ) {
    }

    /**
     * 레거시 배열 입력을 DTO로 감싼다.
     *
     * 배열 기반 resolver/renderer 계약을 DTO 계약으로 이행하는 진입점이다.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: self::stringOrNull($data, 'type'),
            siteName: self::stringOrNull($data, 'siteName'),
            browserTitle: self::stringOrNull($data, 'browserTitle'),
            pageTitle: self::stringOrNull($data, 'pageTitle'),
            url: self::stringOrNull($data, 'url'),
            description: self::stringOrNull($data, 'description'),
            keywords: $data['keywords'] ?? null,
            author: self::stringOrNull($data, 'author'),
            images: self::imagesOrEmpty($data),
            robots: self::stringOrNull($data, 'robots'),
        );
    }

    /**
     * 렌더러 내부 구현이 아직 기대하는 배열 계약으로 펼친다.
     *
     * DTO 전환 중인 렌더러들이 기존 키 기반 로직을 그대로 재사용할 수 있게 한다.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type,
            'siteName' => $this->siteName,
            'browserTitle' => $this->browserTitle,
            'pageTitle' => $this->pageTitle,
            'url' => $this->url,
            'description' => $this->description,
            'keywords' => $this->keywords,
            'author' => $this->author,
            'images' => $this->images,
            'robots' => $this->robots,
        ], $this->shouldSerialize(...));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function stringOrNull(array $data, string $key): ?string
    {
        return is_string($data[$key] ?? null)
            ? $data[$key]
            : null;
    }

    /**
     * 이미지 컬렉션 필드가 배열일 때만 유지하고, 그 외 입력은 빈 목록으로 정규화한다.
     *
     * @param array<string, mixed> $data
     *
     * @return array<int, array{
     *     url: string,
     *     width?: int|null,
     *     height?: int|null
     * }>
     */
    private static function imagesOrEmpty(array $data): array
    {
        return is_array($data['images'] ?? null)
            ? $data['images']
            : [];
    }

    /**
     * 직렬화 대상에서 null, 빈 문자열, 빈 배열을 제거할지 판단한다.
     */
    private function shouldSerialize(mixed $value): bool
    {
        return ! in_array($value, [null, '', []], true);
    }
}
