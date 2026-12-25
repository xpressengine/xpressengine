<?php

/**
 * Interface MetadataResolver
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Resolvers\Contracts;

use Xpressengine\Seo\SeoMetadata;
use Xpressengine\Seo\SeoUsable;

/**
 * Interface MetadataResolver
 *
 * Metadata Resolver 인터페이스.
 *
 * 다양한 소스에서 데이터를 수집하여 SEO 메타데이터 배열을 생성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Resolvers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface MetadataResolver
{
    /**
     * 현재 페이지 컨텍스트와 콘텐츠 객체를 조합해 SEO 원본 데이터를 만든다.
     */
    public function toData(?SeoUsable $seoUsable): SeoMetadata;
}
