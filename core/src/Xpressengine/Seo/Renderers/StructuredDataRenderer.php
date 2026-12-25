<?php

/**
 * Class StructuredDataRenderer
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

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use JsonException;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Seo\Builders\StructuredDataBuilder;
use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class StructuredDataRenderer
 *
 * 구조화 데이터 Renderer.
 *
 * 검색 엔진이 사이트 구조를 더 잘 이해할 수 있도록
 * Schema.org 표준에 따른 JSON-LD 형식의 구조화 데이터를 생성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StructuredDataRenderer extends BaseRenderer
{
    /**
     * 부모 렌더러 의존성과 JSON-LD 조립기를 함께 주입한다.
     */
    public function __construct(
        FrontendHandler $frontendHandler,
        Request $request,
        UrlGenerator $urlGenerator,
        private readonly StructuredDataBuilder $structuredDataBuilder,
    ) {
        parent::__construct(
            $frontendHandler,
            $request,
            $urlGenerator,
        );
    }

    /**
     * 메타 데이터를 렌더링합니다.
     *
     * @throws JsonException
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $this->addStructuredDataScript($seoMetadata);

        parent::exec($seoMetadata);
    }

    /**
     * 구조화 데이터를 JSON-LD 스크립트로 변환하여 <head>에 삽입합니다.
     *
     * @throws JsonException
     */
    private function addStructuredDataScript(SeoMetadata $seoMetadata): void
    {
        $this->frontendHandler->html('siteInfoStructuredData')
            ->content($this->structuredDataBuilder->buildContent($seoMetadata))
            ->appendTo('head')
            ->load();
    }
}
