<?php

/**
 * Class BrowserTitleRenderer
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Renderers;

use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\SeoMetadata;

/**
 * 브라우저 타이틀 Renderer.
 *
 * HTML <title> 태그를 생성하고 출력합니다.
 */
final class BrowserTitleRenderer extends BaseRenderer
{
    /**
     * 메타 데이터를 렌더링합니다.
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $data = $seoMetadata->toArray();

        if (blank($data['browserTitle'] ?? null)) {
            return;
        }

        $this->frontendHandler->title(
            $data['browserTitle'],
        );
    }
}
