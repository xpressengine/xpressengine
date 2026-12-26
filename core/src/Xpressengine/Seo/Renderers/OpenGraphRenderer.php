<?php

/**
 * Class OpenGraphRenderer
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Renderers;

use Illuminate\Support\Collection;
use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class OpenGraphRenderer
 *
 * Open Graph 메타 태그 Renderer.
 *
 * 소셜 미디어(Facebook, KakaoTalk 등) 공유 시 사용되는
 * Open Graph 프로토콜 메타 태그를 생성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class OpenGraphRenderer extends BaseRenderer
{
    /**
     * Open Graph 메타 항목 매핑
     *
     * key   : SEO 데이터 키
     * value : Open Graph meta property
     *
     * @var array<string, string>
     */
    protected array $metaItems = [
        'type' => 'og:type',
        'url' => 'og:url',
        'siteName' => 'og:site_name',
        'title' => 'og:title',
        'description' => 'og:description',
        'author' => 'og:article:author',
        'image' => 'og:image',
        'image_width' => 'og:image:width',
        'image_height' => 'og:image:height',
    ];

    /**
     * property 속성으로 출력해야 하는 항목 목록
     *
     * @var string[]
     */
    protected array $properties = [
        'type',
        'url',
        'siteName',
        'title',
        'description',
        'author',
        'image',
        'image_width',
        'image_height',
    ];

    /**
     * 길이 제한이 필요한 항목 정의
     *
     * @var array<string, int>
     */
    protected array $cuts = [
        'description' => 100,
    ];

    /**
     * 절대 경로(host 포함)로 변환해야 하는 항목
     *
     * @var string[]
     */
    protected array $needHost = ['image'];

    /**
     * 메타 데이터를 렌더링합니다.
     *
     * Open Graph는 여러 개의 이미지 메타 태그를 출력할 수 있으므로,
     * images 데이터를 분리하여 순번 기반으로 처리합니다.
     *
     * @see BaseMetadataResolver
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $renderData = $seoMetadata->toArray();
        $images = $this->extractImages($renderData);

        $normalizedData = $this->normalize(
            data: $renderData,
        );

        parent::exec(SeoMetadata::fromArray($normalizedData));

        (new Collection($images))->each(
            callback: function (array $image): void {
                $this->addImageMeta($image);
            },
        );
    }

    /**
     * Open Graph 렌더링을 위한 데이터 정규화.
     *
     * [설계 의도]
     * - 내부 SEO 키(browserTitle/pageTitle)를 OG 표준 키(title)로 변환한다.
     * - OG는 브라우저 노출 제목을 우선 사용한다.
     */
    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        // og:title 생성 정책
        $data['title'] =
            $data['browserTitle']
            ?? $data['pageTitle']
            ?? $data['title']
            ?? null;

        // 이미지 해제.
        if (array_key_exists('images', $data)) {
            unset($data['images']);
        }

        return $data;
    }

    /**
     * Open Graph 이미지 데이터를 분리한다.
     *
     * [설계 의도]
     * - images 키를 분리하여 기본 메타 루프에서 제외한다.
     * - 다중 이미지 지원을 위한 전처리 단계.
     *
     * @param array<string, mixed> $data
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractImages(array $data): array
    {
        if (! isset($data['images']) || ! is_array($data['images'])) {
            return [];
        }

        $images = [];

        foreach ($data['images'] as $image) {
            if (! is_array($image)) {
                continue;
            }

            $url = $image['url'] ?? null;

            if (! is_string($url)) {
                continue;
            }

            if ($url === '') {
                continue;
            }

            $images[] = $image;
        }

        return $images;
    }

    /**
     * 이미지 관련 Open Graph 메타 태그를 추가한다.
     *
     * @param array<string, mixed> $image
     */
    private function addImageMeta(array $image): void
    {
        $this->addMeta('image', $image['url']);

        if (isset($image['width'])) {
            $this->addMeta('image_width', $image['width']);
        }

        if (isset($image['height'])) {
            $this->addMeta('image_height', $image['height']);
        }
    }
}
