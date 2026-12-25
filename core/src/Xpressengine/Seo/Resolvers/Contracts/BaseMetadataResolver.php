<?php

/**
 * Class BaseMetadataResolver
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Resolvers\Contracts;

use Xpressengine\Media\MediaManager;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Seo\SeoUsable;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Translation\Translator;
use Xpressengine\User\UserInterface;

/**
 * Class BaseMetadataResolver
 *
 * Metadata Resolver 기본 추상 클래스.
 *
 * SEO 데이터를 처리하기 위한 기본 구조와 공통 메서드를 제공합니다.
 * 다양한 소스(사이트 설정, SeoUsable 객체 등)에서 메타 태그 생성에 필요한 데이터를 추출하고 가공합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class BaseMetadataResolver implements MetadataResolver
{
    /**
     * BaseMetadataResolver 생성자.
     */
    public function __construct(
        protected readonly SiteHandler $siteHandler,
        protected readonly Presenter $presenter,
        protected readonly SeoSetting $seoSetting,
        protected readonly MediaManager $mediaManager,
        protected readonly FrontendHandler $frontendHandler,
        protected readonly Translator $translator,
    ) {
    }

    /**
     * SeoUsable 객체를 기반으로 SEO 메타 데이터 배열을 생성한다.
     *
     * - 사이트 기본 설정(siteName 등)과 콘텐츠별 데이터(SeoUsable)를 병합한다.
     * - 비어 있는 값은 array_filter에 의해 자동 제거된다.
     * - 실제 출력 형식(OpenGraph, Twitter Card 등)은 Importer에서 처리한다.
     */
    public function toData(?SeoUsable $seoUsable): SeoMetadata
    {
        return new SeoMetadata(
            type: $this->type($seoUsable),
            siteName: $this->siteName(),
            browserTitle: $this->browserTitle($seoUsable),
            pageTitle: $this->pageTitle($seoUsable),
            url: $this->url($seoUsable),
            description: $this->description($seoUsable),
            keywords: $this->keywords($seoUsable),
            author: $this->author($seoUsable),
            images: $this->images($seoUsable),
        );
    }

    /**
     * SEO 타입을 반환한다.
     *
     * OpenGraph 등의 메타 태그에서 사용되는 type 값(e.g. website, article 등)을 정의한다.
     * 구현체에서 페이지 성격에 맞게 구체화한다.
     */
    abstract protected function type(?SeoUsable $seoUsable): string;

    /**
     * 사이트 이름을 반환한다.
     *
     * - SiteConfig에서 siteTitle을 가져온다.
     * - 번역 키인 경우 xe_trans()를 통해 변환한다.
     * - 설정이 없거나 비어 있으면 null을 반환한다.
     */
    protected function siteName(): ?string
    {
        $configEntity = $this->siteHandler->getSiteConfig();
        $siteTitle = $configEntity->get('site_title');

        if (is_string($siteTitle) && $siteTitle !== '') {
            return $this->translate($siteTitle);
        }

        return null;
    }

    /**
     * 브라우저 타이틀(title 태그)을 생성한다.
     *
     * 일반적으로 <title> 태그에 사용되며,
     * 사이트 이름 + 페이지 제목 등의 조합을 담당한다.
     */
    abstract protected function browserTitle(?SeoUsable $seoUsable): string;

    /**
     * 페이지 내 표시용 제목을 반환한다.
     *
     * OpenGraph, Twitter Card 등에서 사용되는
     * 콘텐츠 중심의 제목을 의미한다.
     */
    abstract protected function pageTitle(?SeoUsable $seoUsable): ?string;

    /**
     * SEO 대상 URL을 반환한다.
     *
     * SeoUsable에서 제공하는 URL을 그대로 사용하며,
     * 값이 없으면 null을 반환한다.
     */
    protected function url(?SeoUsable $seoUsable): ?string
    {
        return $seoUsable?->getUrl();
    }

    /**
     * SEO description 값을 반환한다.
     *
     * 우선순위:
     * 1. SeoUsable에서 제공한 description
     * 2. 설정값(seoSetting)의 기본 description
     *
     * 문자열 정제(escape 문자 제거 등)도 함께 수행한다.
     */
    protected function description(?SeoUsable $seoUsable): ?string
    {
        $description = $seoUsable?->getDescription();

        if (blank($description)) {
            $descriptionLangKey = $this->seoSetting->get('description');

            if (is_string($descriptionLangKey) && $descriptionLangKey !== '') {
                $description = $this->translate($descriptionLangKey);
            }
        }

        return is_string($description)
            ? str_replace('\"', '', $description)
            : null;
    }

    /**
     * SEO keywords 값을 반환한다.
     *
     * 우선순위:
     * 1. SeoUsable에서 제공한 키워드
     * 2. 설정값(seoSetting)의 기본 키워드
     *
     * 배열인 경우 콤마(,)로 연결하여 문자열로 변환한다.
     */
    protected function keywords(?SeoUsable $seoUsable): ?string
    {
        $keywords = $seoUsable?->getKeyword();

        if (blank($keywords)) {
            $keywordLangKey = $this->seoSetting->get('keywords');

            if (is_string($keywordLangKey) && $keywordLangKey !== '') {
                $keywords = $this->translate($keywordLangKey);
            }
        }

        if (is_array($keywords)) {
            return implode(',', array_map(strval(...), $keywords));
        }

        return is_string($keywords) ? $keywords : null;
    }

    /**
     * 콘텐츠 작성자 정보를 반환한다.
     *
     * - UserInterface 인스턴스인 경우 display name을 반환한다.
     * - 문자열이면 그대로 반환한다.
     * - 그 외 타입이면 null을 반환한다.
     */
    protected function author(?SeoUsable $seoUsable): ?string
    {
        $author = $seoUsable?->getAuthor();

        if ($author instanceof UserInterface) {
            return $author->getDisplayName();
        }

        return is_string($author) ? $author : null;
    }

    protected function translate(string $key): string
    {
        $translated = $this->translator->trans($key);

        return is_scalar($translated) ? (string) $translated : $key;
    }

    /**
     * SEO 메타 이미지 정보를 반환한다.
     *
     * OpenGraph, Twitter Card 등에서 사용할 이미지 데이터를 구성한다.
     * 구현체에서 페이지 성격에 맞는 이미지 추출 로직을 정의한다.
     *
     * @return array<int, array{
     *     url: string,
     *     width?: int|null,
     *     height?: int|null
     * }>
     */
    abstract protected function images(?SeoUsable $seoUsable): array;
}
