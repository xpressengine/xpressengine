<?php

/**
 * Class PublicMetadataResolver
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Resolvers;

use Xpressengine\Media\Models\Media;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoUsable;
use Xpressengine\Storage\Models\File;

/**
 * Class PublicMetadataResolver
 *
 * 사용자 페이지 메타데이터 Resolver.
 *
 * 일반 사용자 페이지 요청 시 SEO 데이터를 가공하는 역할을 담당합니다.
 * 메뉴 아이템, 프론트엔드 출력 설정, 또는 SeoUsable 객체의 데이터를 우선순위에 따라 조합하여
 * 브라우저 타이틀과 메타 정보를 생성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PublicMetadataResolver extends BaseMetadataResolver
{
    /**
     * SEO 타입을 반환합니다.
     *
     * SeoUsable 객체가 있으면 'article', 없으면 'website'로 설정합니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체 또는 null
     *
     * @return string SEO 타입 ('article' 또는 'website')
     */
    protected function type(?SeoUsable $seoUsable): string
    {
        return $seoUsable instanceof SeoUsable ? 'article' : 'website';
    }

    /**
     * 사이트 이름을 반환합니다.
     *
     * 사이트 설정(SiteConfig)에서 사이트 제목을 가져옵니다.
     *
     * @return string|null 사이트 이름 또는 null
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
     * 브라우저 타이틀을 생성합니다.
     *
     * "페이지 타이틀 - 메뉴 타이틀 | 메인 타이틀" 형식으로 구성됩니다.
     * 메뉴 타이틀은 SeoUsable(게시물 등) 페이지에서만 추가됩니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string 생성된 브라우저 타이틀
     */
    protected function browserTitle(?SeoUsable $seoUsable): string
    {
        if (app()->bound('config') && config('xe.php85_preserve_legacy_titles', false)) {
            return $this->legacyBrowserTitle($seoUsable);
        }

        $pageTitle = implode(' - ', $this->uniqueTitles([
            $this->seoUsableTitle($seoUsable),
            $seoUsable instanceof SeoUsable ? $this->currentMenuTitle() : null,
        ]));

        return implode(' | ', $this->uniqueTitles([
            $pageTitle,
            $this->mainTitle(),
        ]));
    }

    /**
     * 페이지 타이틀을 반환합니다.
     *
     * SeoUsable 객체, 메뉴 아이템, 또는 프론트엔드 설정에서 타이틀을 추출합니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string|null 페이지 타이틀
     */
    protected function pageTitle(?SeoUsable $seoUsable): ?string
    {
        return $this->seoUsableTitle(
            seoUsable: $seoUsable,
        );
    }

    /**
     * SEO 이미지 목록을 생성합니다.
     *
     * SeoUsable 이미지, 메뉴 아이템 이미지, 사이트 대표 이미지를 수집하여 반환합니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return array<int, array{
     *     url: string,
     *     width?: int|null,
     *     height?: int|null
     * }> 이미지 정보 목록
     */
    protected function images(?SeoUsable $seoUsable): array
    {
        $images = $seoUsable?->getImages() ?: [];

        $menuItem = $this->resolveCurrentMenuItem();
        $menuItemImage = $menuItem?->getAttribute('menuImage');

        if (filled($menuItemImage)) {
            $images[] = $menuItemImage;
        }

        if (filled($settingsImage = $this->seoSetting->getSiteImage())) {
            $images[] = $settingsImage;
        }

        $normalizedImages = [];

        foreach ($images as $image) {
            $normalizedImage = $this->normalizeImage($image);

            if ($normalizedImage !== null) {
                $normalizedImages[] = $normalizedImage;
            }
        }

        return $normalizedImages;
    }

    private function legacyBrowserTitle(?SeoUsable $seoUsable): string
    {
        $main = (string) $this->seoSetting->get('mainTitle');

        if ($seoUsable === null) {
            $subtitle = (string) $this->seoSetting->get('subTitle');

            if ($main !== '' || $subtitle !== '') {
                return implode(' - ', array_filter([
                    $this->translate($main),
                    $this->translate($subtitle),
                ], static fn (string $title): bool => $title !== ''));
            }
        }

        $site = $this->translate($main !== '' ? $main : (string) $this->frontendHandler->output('title'));

        if ($seoUsable === null) {
            return $site;
        }

        $article = $this->uniqueTitles([
            strip_tags(html_entity_decode((string) $seoUsable->getTitle())),
            $this->currentMenuTitle(),
        ]);

        return implode(' | ', $this->uniqueTitles([
            implode(' - ', $article),
            strip_tags(html_entity_decode($site)),
        ]));
    }

    /**
     * 현재 요청의 메뉴 아이템 제목을 반환한다.
     */
    private function currentMenuTitle(): ?string
    {
        $menuTitle = $this->resolveCurrentMenuItem()?->title;

        return filled($menuTitle)
            ? trim(strip_tags(html_entity_decode((string) $menuTitle)))
            : null;
    }

    /**
     * SeoUsable 관련 타이틀을 해결합니다.
     *
     * 우선순위:
     * 1. SeoUsable 객체의 getTitle()
     * 2. 현재 메뉴 아이템의 타이틀
     * 3. 프론트엔드 핸들러의 'title' 출력값
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string|null 해결된 타이틀
     */
    private function seoUsableTitle(?SeoUsable $seoUsable): ?string
    {
        $seoUsableTitle = $seoUsable?->getTitle();

        if (filled($seoUsableTitle)) {
            return strip_tags(
                html_entity_decode((string) $seoUsableTitle),
            );
        }

        $menuItem = $this->resolveCurrentMenuItem();

        // SeoUsable 제목이 비어 있으면 현재 메뉴 제목을 두 번째 우선순위 fallback으로 사용한다.
        if (filled($menuItem?->title)) {
            return $menuItem->title;
        }

        $frontendTitle = $this->frontendHandler->output('title');

        if (is_scalar($frontendTitle) && $frontendTitle !== '') {
            return $this->translate((string) $frontendTitle);
        }

        return null;
    }

    /**
     * 메인 타이틀을 반환합니다.
     *
     * SEO 설정의 'mainTitle' 또는 사이트 설정의 'siteTitle'을 사용합니다.
     *
     * @return string|null 메인 타이틀
     */
    private function mainTitle(): ?string
    {
        $mainTitleLanKey = $this->seoSetting->get('mainTitle');

        $mainTitle = is_string($mainTitleLanKey) && $mainTitleLanKey !== ''
            ? $this->translate($mainTitleLanKey)
            : null;

        if (is_string($mainTitle) && $mainTitle !== '') {
            return $mainTitle;
        }

        $siteName = $this->siteName();

        if (is_string($siteName) && $siteName !== '') {
            return $siteName;
        }

        return null;
    }

    /**
     * 브라우저 타이틀에 들어갈 항목을 정리한다.
     *
     * 같은 문자열이 반복되면 한 번만 출력한다.
     *
     * @param array<int, string|null> $titles
     *
     * @return array<int, string>
     */
    private function uniqueTitles(array $titles): array
    {
        $filteredTitles = array_filter(
            $titles,
            static fn (?string $title): bool => filled($title),
        );

        return array_values(array_unique(
            array_map(
                static fn (string $title): string => trim($title),
                $filteredTitles,
            ),
            flags: SORT_STRING,
        ));
    }

    /**
     * 현재 요청의 메뉴 아이템을 반환합니다.
     *
     * @return MenuItem|null 현재 메뉴 아이템
     */
    private function resolveCurrentMenuItem(): ?MenuItem
    {
        return $this->presenter->getInstanceConfig()->getMenuItem();
    }

    /**
     * 문자열 URL, Media, File 입력을 공통 이미지 메타 배열 형식으로 정규화한다.
     *
     * @return array{
     *     url: string,
     *     width?: int|null,
     *     height?: int|null
     * }|null
     */
    private function normalizeImage(mixed $image): ?array
    {
        // 문자열 URL은 별도 해석 없이 그대로 메타 이미지 주소로 사용한다.
        if (is_string($image) && $image !== '') {
            return [
                'url' => $image,
            ];
        }

        // 이미 Media 객체인 경우, 저장된 원본 URL과 크기를 그대로 읽어온다.
        if ($image instanceof Media) {
            return [
                'url' => $image->url(),
                'width' => $image->meta->width ?? null,
                'height' => $image->meta->height ?? null,
            ];
        }

        // File 이지만 Media로 판별되는 경우만 변환해서 메타 정보를 추출한다.
        if ($image instanceof File && $this->mediaManager->is($image)) {
            $media = $this->mediaManager->make($image);

            return [
                'url' => $media->url(),
                'width' => $media->meta->width ?? null,
                'height' => $media->meta->height ?? null,
            ];
        }

        return null;
    }
}
