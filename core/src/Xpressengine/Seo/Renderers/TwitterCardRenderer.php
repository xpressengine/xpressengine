<?php

/**
 * Class TwitterCardRenderer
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

use Illuminate\Support\Arr;
use Xpressengine\Seo\Renderers\Contracts\BaseRenderer;
use Xpressengine\Seo\Resolvers\Contracts\BaseMetadataResolver;
use Xpressengine\Seo\SeoMetadata;

/**
 * Class TwitterCardRenderer
 *
 * 트위터 카드 Renderer.
 *
 * 트위터 공유 시 사용되는 트위터 카드(Twitter Card) 메타 태그를 생성합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Renderers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TwitterCardRenderer extends BaseRenderer
{
    /**
     * Twitter Card 메타 항목 매핑
     *
     * key   : SEO 데이터 키
     * value : Twitter meta name
     *
     * @var array<string, string>
     */
    protected array $metaItems = [
        'type' => 'twitter:card',
        'username' => 'twitter:site',
        'title' => 'twitter:title',
        'description' => 'twitter:description',
        'images' => 'twitter:image',
        'url' => 'twitter:url',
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
    protected array $needHost = ['images'];

    /**
     * Twitter Card 메타 렌더링 실행.
     *
     * @see BaseMetadataResolver
     */
    public function exec(SeoMetadata $seoMetadata): void
    {
        $data = $seoMetadata->toArray();
        $normalizedData = $this->normalize($data);

        parent::exec(SeoMetadata::fromArray($normalizedData));
    }

    /**
     * Twitter Card 렌더링을 위한 데이터 정규화.
     *
     * [정책]
     * - twitter:card 기본값은 summary.
     * - browserTitle → pageTitle → 기존 title 순으로 twitter:title 구성.
     * - author가 존재하면 @prefix를 붙여 twitter:site로 사용.
     */
    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        // 1기본 카드 타입 설정
        $data['type'] ??= 'summary';

        // title 정규화
        $data['title'] =
            Arr::get($data, 'browserTitle')
            ?? Arr::get($data, 'pageTitle')
            ?? Arr::get($data, 'title')
            ?? null;

        // author → twitter:site 변환 (@ prefix 보장)
        $author = $data['author'] ?? null;

        if (is_string($author) && $author !== '') {
            $username = ltrim($author, '@');
            $data['username'] = '@'.$username;
        }

        return $data;
    }
}
