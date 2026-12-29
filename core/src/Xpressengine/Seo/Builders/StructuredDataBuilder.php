<?php

/**
 * Class StructuredDataBuilder
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Builders;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Arr;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class StructuredDataBuilder
 *
 * Schema.org 구조화 데이터(WebPage 기준)를 조립하는 빌더.
 *
 * [설계 의도]
 * - build()는 조립 책임만 가진다.
 * - 세부 정책은 extract* 메서드에서 캡슐화한다.
 * - 향후 Product / Article 등 타입 확장 시 분기 지점을 최소화한다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StructuredDataBuilder
{
    private const string DEFAULT_APP_NAME = '엑스이허브 주식회사';

    private const string DEFAULT_APP_URL = 'https://www.xpressengine.com/';

    public function __construct(
        private UrlGenerator $urlGenerator,
        private ConfigRepository $configRepository,
    ) {
    }

    /**
     * JSON-LD 스크립트 태그를 생성한다.
     *
     * @see          BaseMetadataResolver
     */
    public function buildContent(SeoMetadata $seoMetadata): string
    {
        // 검색엔진이 읽을 JSON-LD 본문을 만들고, 직렬화 실패는 예외로 즉시 드러낸다.
        $structuredData = json_encode(
            $this->build($seoMetadata),
            JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_THROW_ON_ERROR,
        );

        return '<script type="application/ld+json">'.$structuredData.'</script>';
    }

    /**
     * WebPage 기준 구조화 데이터 배열을 생성한다.
     *
     * @return array<string, mixed>
     *
     * @see BaseMetadataResolver
     */
    public function build(SeoMetadata $seoMetadata): array
    {
        $data = $seoMetadata->toArray();

        return [
            '@context' => 'https://schema.org',
            '@type' => Arr::get($data, 'type', 'WebPage'),

            'inLanguage' => app()->getLocale(),

            'name' => $this->extractName($data),
            'description' => $this->extractDescription($data),
            'url' => $this->extractUrl(),

            'isPartOf' => $this->extractIsPartOf($data),
            'publisher' => $this->extractPublisher(),
        ];
    }

    /**
     * name 필드 생성 정책.
     *
     * 우선순위:
     * pageTitle → siteName → browserTitle
     *
     * [설계 의도]
     * - fallback 정책을 단일 지점으로 통합한다.
     * - 항상 UTF-8 문자열을 반환한다.
     *
     * @param array<string, mixed> $data
     */
    private function extractName(array $data): string
    {
        $title = Arr::get($data, 'pageTitle')
            ?? Arr::get($data, 'browserTitle')
            ?? Arr::get($data, 'siteName')
            ?? '';

        if (! is_scalar($title)) {
            return '';
        }

        $encoded = mb_convert_encoding((string) $title, 'UTF-8', 'auto');

        return $encoded === false ? '' : $encoded;
    }

    /**
     * description 정규화 정책.
     *
     * [설계 의도]
     * - null/빈 값은 null 반환.
     * - 문자열은 trim 처리.
     * - 향후 길이 제한, HTML 제거 정책 확장 가능.
     *
     * @param array<string, mixed> $data
     */
    private function extractDescription(array $data): ?string
    {
        $description = Arr::get($data, 'description');

        if (! is_scalar($description) || blank($description)) {
            return null;
        }

        return trim((string) $description);
    }

    /**
     * 현재 페이지 URL 생성 정책.
     *
     * 현재 URL 생성 책임은 UrlGenerator에 위임해 호출부가 Request를 직접 넘기지 않게 한다.
     */
    private function extractUrl(): string
    {
        return urldecode($this->urlGenerator->current());
    }

    /**
     * WebSite 스키마 구성.
     *
     * [설계 의도]
     * - 현재 페이지가 어떤 WebSite에 속하는지 명시.
     * - siteName이 없으면 null 허용.
     * - 향후 멀티 사이트 대응 시 이 메서드에서 확장.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, string|null>
     */
    private function extractIsPartOf(array $data): array
    {
        $siteName = Arr::get($data, 'siteName');

        return [
            '@type' => 'WebSite',
            'name' => is_scalar($siteName) && $siteName !== '' ? (string) $siteName : null,
            'url' => $this->urlGenerator->to(''),
        ];
    }

    /**
     * Publisher(Organization) 스키마 구성.
     *
     * [설계 의도]
     * - 현재 사이트의 발행 주체를 명시.
     * - 하드코딩 대신 향후 config 기반 전환 가능.
     *
     * @return array<string, string>
     */
    private function extractPublisher(): array
    {
        $appName = $this->configRepository->get('app.name', self::DEFAULT_APP_NAME);
        $appUrl = $this->configRepository->get('app.url', self::DEFAULT_APP_URL);

        return [
            '@type' => 'Organization',
            'name' => is_string($appName) ? $appName : self::DEFAULT_APP_NAME,
            'url' => is_string($appUrl) ? $appUrl : self::DEFAULT_APP_URL,
        ];
    }
}
