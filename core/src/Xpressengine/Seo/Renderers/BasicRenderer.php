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

use Illuminate\Support\Facades\Gate;
use Xpressengine\Http\Request;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Seo\LocalizedUrls;
use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Models\Guest;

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
        $this->addLocalizedLinks($seoMetadata);
        parent::exec($seoMetadata);
    }

    private function addLocalizedLinks(SeoMetadata $metadata): void
    {
        $request = $this->request;

        if (! $request instanceof Request || ! $request->isMethodSafe() || $request->isSystemPath($request->path())
            || preg_match('/\b(noindex|none)\b/i', $metadata->robots ?? '')) {
            return;
        }

        $item = InstanceConfig::instance()->getMenuItem();

        if ($item !== null && Gate::forUser(new Guest)->denies('access', $item)) {
            return;
        }

        $links = app(LocalizedUrls::class);
        $urls = $links->forPage($request, $metadata->url);
        $locale = app(Translator::class)->getLocale();

        if (! isset($urls[$locale])) {
            return;
        }

        $html = '<link rel="canonical" href="'.e($urls[$locale]).'" />';

        foreach ($links->alternates($urls) as $language => $url) {
            $html .= "\n".'<link rel="alternate" hreflang="'.e($language).'" href="'.e($url).'" />';
        }

        $this->frontendHandler->html('canonical')
            ->content($html)
            ->prependTo('head')
            ->load();
    }
}
