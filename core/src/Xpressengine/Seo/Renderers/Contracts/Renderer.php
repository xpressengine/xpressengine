<?php

/**
 * Interface Renderer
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

use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;

/**
 * Interface Renderer
 *
 * Renderer 인터페이스.
 *
 * SEO 메타 태그를 렌더링하는 모든 Renderer가 구현해야 하는 인터페이스입니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface Renderer
{
    /**
     * 정규화된 SEO 데이터를 자신이 담당하는 출력 형식으로 변환한다.
     *
     * @see BaseMetadataResolver
     */
    public function exec(SeoMetadata $seoMetadata): void;
}
