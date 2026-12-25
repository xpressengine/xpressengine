<?php

/**
 * Class BaseRenderer
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Renderers\Contracts;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class BaseRenderer
 *
 * BaseRenderer 추상 클래스.
 *
 * 메타 태그를 생성하고 HTML 헤더에 주입하는 Renderer들의 기본 클래스입니다.
 * 데이터 추출, 태그 생성, URL 처리 등의 공통 기능을 제공합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class BaseRenderer implements Renderer
{
    /**
     * 메타 태그로 출력할 항목 매핑
     *
     * key   : SEO 데이터 키
     * value : HTML meta name 또는 property 값
     *
     * @var array<string, string>
     */
    protected array $metaItems = [];

    /**
     * property 속성을 사용하는 메타 항목 목록
     *
     * 예: Open Graph(og:*) 계열
     *
     * @var string[]
     */
    protected array $properties = [];

    /**
     * 길이 제한이 필요한 항목 정의
     *
     * key   : 항목명
     * value : 최대 길이
     *
     * @var array<string, int>
     */
    protected array $cuts = [];

    /**
     * 호스트를 포함한 절대 경로로 변환해야 하는 항목 목록
     *
     * @var string[]
     */
    protected array $needHost = [];

    /**
     * 모든 SEO renderer가 공유하는 HTML 출력 의존성을 구성한다.
     */
    public function __construct(
        protected readonly FrontendHandler $frontendHandler,
        protected readonly Request $request,
        protected readonly UrlGenerator $urlGenerator,
    ) {
    }

    /**
     * Rendering 작업을 실행한다.
     *
     * - 전달받은 SEO 데이터를 기반으로 메타 태그를 생성한다.
     * - URL을 정규화하고, metaItems 기준으로 메타 태그를 출력한다.
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $renderData = $seoMetadata->toArray();
        $renderData['url'] = $this->extractUrl($renderData);

        foreach (array_keys($this->metaItems) as $key) {
            if (! isset($renderData[$key])) {
                continue;
            }

            if ($key === 'images' && is_array($renderData[$key])) {
                /**
                 * @var array<int, array{
                 *     url: string,
                 *     width?: int|null,
                 *     height?: int|null
                 * }> $images
                 */
                $images = $renderData[$key];

                $this->addMeta(
                    $key,
                    array_map(
                        static fn (array $image): string => $image['url'],
                        $images,
                    ),
                );

                continue;
            }

            $this->addMeta($key, $renderData[$key]);
        }
    }

    /**
     * 데이터 배열에서 URL을 추출하고 HTML-safe 처리한다.
     *
     * @param array<string, mixed> $data
     */
    protected function extractUrl(array $data): string
    {
        $url = $data['url'] ?? $this->request->fullUrl();

        $normalizedUrl = is_scalar($url) ? (string) $url : $this->request->fullUrl();

        return htmlspecialchars($normalizedUrl, ENT_QUOTES, 'UTF-8', false);
    }

    /**
     * 메타 태그를 추가한다.
     *
     * - 길이 제한(cut)
     * - 절대 경로 변환
     * - name/property 구분
     */
    protected function addMeta(string $key, mixed $contents): void
    {
        $values = is_array($contents) ? $contents : [$contents];

        (new Collection($values))->map(
            callback: function (mixed $content) use ($key): string {
                $normalized = is_scalar($content) ? (string) $content : '';
                $cutsLength = Arr::get($this->cuts, $key);

                if (is_int($cutsLength)) {
                    return Str::limit($normalized, $cutsLength);
                }

                return $normalized;
            },
        )->map(
            callback: function (string $content) use ($key): string {
                if ($key === 'url') {
                    $content = $this->prependHost($content, false);
                } elseif (in_array($key, $this->needHost, true)) {
                    $content = $this->prependHost($content);
                }

                return $content;
            },
        )->each(
            callback: function (string $content) use ($key): void {
                $metaItem = $this->metaItems[$key];

                $meta = $this->frontendHandler->meta();

                if (in_array($key, $this->properties, true)) {
                    $meta->property($metaItem);
                } else {
                    $meta->name($metaItem);
                }

                $meta->content($content)->load();
            },
        );
    }

    /**
     * URL에 호스트를 붙여 절대 경로로 변환한다.
     *
     * @param bool $isAsset asset URL 여부
     */
    protected function prependHost(string $url, bool $isAsset = true): string
    {
        if ($isAsset) {
            return $this->urlGenerator->asset($url);
        }

        return $this->urlGenerator->to($url);
    }
}
