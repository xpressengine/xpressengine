<?php

/**
 * Class BasicRenderer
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

use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class BasicRenderer
 *
 * 기본 SEO 메타 태그 Renderer.
 *
 * 표준 메타 태그(keywords, description)와 캐노니컬(canonical) 링크를 생성합니다.
 * 가장 기본적인 검색 엔진 최적화 태그를 담당합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BasicRenderer extends BaseRenderer
{
    /**
     * 메타 태그로 출력할 항목 목록
     *
     * key   : SEO 데이터 키
     * value : HTML meta name
     *
     * @var array<string, string>
     */
    protected array $metaItems = [
        'keywords' => 'keywords',
        'description' => 'description',
        'robots' => 'robots',
    ];

    /**
     * 길이 제한이 필요한 항목 정의
     *
     * key   : 항목명
     * value : 최대 길이
     *
     * @var array<string, int>
     */
    protected array $cuts = [
        'description' => 100,
    ];

    /**
     * 메타 데이터를 렌더링합니다.
     *
     * @see BaseMetadataResolver
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $data = $seoMetadata->toArray();
        $url = $this->extractUrl($data);
        $this->addCanonicalMeta($url);

        parent::exec($seoMetadata);
    }

    /**
     * Canonical 메타 태그를 <head> 영역에 삽입한다.
     *
     * - 중복 URL로 인한 SEO 패널티를 방지하기 위함
     * - 현재 페이지의 대표 URL을 검색 엔진에 명시한다
     * - 항상 절대 경로(host 포함)로 출력된다
     */
    private function addCanonicalMeta(string $url): void
    {
        if (blank($url)) {
            return;
        }

        // canonical 링크는 같은 콘텐츠의 여러 접근 URL 중 검색엔진이 대표로 인식할 URL을 고정한다.
        $this->frontendHandler->html('canonical')
            ->content($this->makeCanonical($url))
            ->prependTo('head')
            ->load();
    }

    /**
     * Canonical link 태그 HTML을 생성한다.
     *
     * 항상 절대 경로(host 포함) 형태로 반환한다.
     */
    private function makeCanonical(string $url): string
    {
        return '<link rel="canonical" href="'.$this->prependHost($url).'" />';
    }
}
