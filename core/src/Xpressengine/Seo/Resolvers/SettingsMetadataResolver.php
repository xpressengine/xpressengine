<?php

/**
 * Class SettingsMetadataResolver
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

use Xpressengine\Http\Request;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Media;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Seo\SeoUsable;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Translation\Translator;

/**
 * Class SettingsMetadataResolver
 *
 * 관리자 페이지 메타데이터 Resolver.
 *
 * 관리자 페이지(Settings) 요청 시 SEO 데이터를 가공하는 역할을 담당합니다.
 * 관리자 메뉴의 타이틀 등을 활용하여 브라우저 타이틀을 구성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsMetadataResolver extends BaseMetadataResolver
{
    /**
     * SettingsMetadataResolver 생성자
     */
    public function __construct(
        SiteHandler $siteHandler,
        Presenter $presenter,
        SeoSetting $seoSetting,
        MediaManager $mediaManager,
        FrontendHandler $frontendHandler,
        Translator $translator,
        private readonly Request $request,
    ) {
        parent::__construct(
            $siteHandler,
            $presenter,
            $seoSetting,
            $mediaManager,
            $frontendHandler,
            $translator,
        );
    }

    /**
     * SEO 타입을 반환합니다.
     *
     * 관리자 페이지는 항상 'website' 타입으로 설정됩니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string SEO 타입 ('website')
     */
    protected function type(?SeoUsable $seoUsable): string
    {
        return 'website';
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
     * "섹션 타이틀 | 관리자 | 사이트 타이틀" 형식으로 구성됩니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string 생성된 브라우저 타이틀
     */
    protected function browserTitle(?SeoUsable $seoUsable): string
    {
        $sectionTitle = implode(' - ', array_filter([
            $this->resolveSettingsMenuTitle(),
            $this->resolveSeoUsableTitle($seoUsable),
        ]));

        return implode(' | ', array_filter([
            $sectionTitle,
            $this->translate('xe::adminSettings'),
            $this->resolveMainTitle(),
        ]));
    }

    /**
     * 페이지 타이틀을 반환합니다.
     *
     * SeoUsable 객체 또는 프론트엔드 설정에서 타이틀을 추출합니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string|null 페이지 타이틀
     */
    protected function pageTitle(?SeoUsable $seoUsable): ?string
    {
        return $this->resolveSeoUsableTitle($seoUsable);
    }

    /**
     * SEO 이미지 목록을 생성합니다.
     *
     * SeoUsable 이미지와 사이트 대표 이미지를 수집하여 반환합니다.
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

    /**
     * SeoUsable 관련 타이틀을 해결합니다.
     *
     * 프론트엔드 핸들러의 'title' 출력값이 있으면 우선 사용하고,
     * 없으면 SeoUsable 객체의 getTitle()을 사용합니다.
     *
     * @param SeoUsable|null $seoUsable SeoUsable 객체
     *
     * @return string|null 해결된 타이틀
     */
    private function resolveSeoUsableTitle(?SeoUsable $seoUsable): ?string
    {
        $frontendTitle = $this->frontendHandler->output('title');

        if (is_scalar($frontendTitle) && $frontendTitle !== '') {
            return mb_convert_case(
                $this->translate((string) $frontendTitle),
                MB_CASE_TITLE,
                'UTF-8',
            );
        }

        $seoUsableTitle = $seoUsable?->getTitle();

        if (filled($seoUsableTitle)) {
            return strip_tags(html_entity_decode((string) $seoUsableTitle));
        }

        return null;
    }

    /**
     * 관리자 메뉴 타이틀을 해결합니다.
     *
     * 현재 요청에 해당하는 관리자 메뉴(SettingsMenu)의 타이틀을 반환합니다.
     *
     * @return string|null 관리자 메뉴 타이틀
     */
    private function resolveSettingsMenuTitle(): ?string
    {
        $settingsMenu = $this->resolveCurrentSettingsMenu();

        $settingsMenuTitle = $settingsMenu?->get('title');

        if (is_string($settingsMenuTitle) && $settingsMenuTitle !== '') {
            return mb_convert_case($this->translate($settingsMenuTitle), MB_CASE_TITLE, 'UTF-8');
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
    private function resolveMainTitle(): ?string
    {
        $configEntity = $this->siteHandler->getSiteConfig();

        $mainTitleLanKey = $this->seoSetting->get('mainTitle');

        if (is_string($mainTitleLanKey) && $mainTitleLanKey !== '') {
            return $this->translate($mainTitleLanKey);
        }

        $siteTitle = $configEntity->get('site_title');

        if (is_string($siteTitle) && $siteTitle !== '') {
            return $this->translate($siteTitle);
        }

        return null;
    }

    /**
     * 현재 요청의 관리자 메뉴를 반환합니다.
     *
     * @return SettingsMenu|null 현재 관리자 메뉴
     */
    private function resolveCurrentSettingsMenu(): ?SettingsMenu
    {
        $route = $this->request->route();

        if (! method_exists($route, 'firstSettingsMenu')) {
            return null;
        }

        $settingsMenu = $route->firstSettingsMenu();

        return $settingsMenu instanceof SettingsMenu
            ? $settingsMenu
            : null;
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
