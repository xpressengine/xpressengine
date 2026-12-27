<?php

/**
 * Class SeoRendererExecutor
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

use Xpressengine\Seo\Renderers\Contracts\Renderer;

/**
 * Class SeoRendererExecutor
 *
 * SEO 렌더러 실행기.
 *
 * 등록된 SEO 렌더러 플러그인들을 관리하고 실행하는 책임을 가집니다.
 * SeoHandler에서 실행 책임을 분리하여 단일 책임 원칙(SRP)을 준수합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SeoRendererExecutor
{
    /**
     * @var Renderer[] 실행할 Renderer 목록
     */
    private array $renderers = [];

    /**
     * SEO Renderer를 추가합니다.
     *
     * @param Renderer $renderer 추가할 Renderer 객체
     */
    public function add(Renderer $renderer): void
    {
        $this->renderers[] = $renderer;
    }

    /**
     * 등록된 모든 Renderer를 실행합니다.
     *
     * 각 Renderer는 전달받은 SEO 데이터를 기반으로
     * OpenGraph, Twitter Card 등 각자의 메타 태그를 출력합니다.
     */
    public function execute(SeoMetadata $seoMetadata): void
    {
        foreach ($this->renderers as $renderer) {
            $renderer->exec($seoMetadata);
        }
    }
}
