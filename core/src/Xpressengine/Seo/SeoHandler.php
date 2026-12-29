<?php

/**
 * Class SeoHandler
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
use Xpressengine\Seo\Resolvers\Contracts\MetadataResolver;

/**
 * Class SeoHandler
 *
 * SEO 메타 데이터 생성과 렌더링 흐름을 조율한다.
 *
 * 이 클래스는 개별 SEO 메타 생성 로직을 직접 구현하지 않고,
 * SeoUsable → MetadataResolver → Renderer 흐름을 통해 책임을 분리합니다.
 *
 * [처리 흐름]
 * 1. SeoUsable 객체 추출
 * 2. MetadataResolver를 통한 데이터 가공
 * 3. Renderer들에게 메타 출력 위임
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SeoHandler
{
    /**
     * Will be executed
     */
    private bool $executable = true;

    /**
     * Resolver와 renderer executor를 묶어 하나의 SEO 파이프라인을 구성한다.
     */
    public function __construct(
        private readonly MetadataResolver $metadataResolver,
        private readonly SeoRendererExecutor $seoRendererExecutor,
        private readonly SeoSetting $seoSetting,
    ) {
    }

    /**
     * SEO 데이터를 HTML 헤더에 출력합니다.
     *
     * 전달된 아이템 중 SeoUsable 구현체를 찾아
     * Resolver를 통해 SEO 데이터로 변환한 뒤,
     * Executor를 통해 등록된 Renderer들을 실행합니다.
     *
     * 실행이 중단된 상태(executable=false)일 경우
     * 메타 출력 대신 noindex 설정만 적용됩니다.
     *
     * @param array<int, SeoUsable>|SeoUsable $items SEO 적용 대상 아이템
     */
    public function import(array|SeoUsable $items): void
    {
        if ($this->shouldNotExecute()) {
            $this->seoRendererExecutor->execute(
                new SeoMetadata(robots: 'noindex'),
            );

            return;
        }

        $seoMetadata = $this->metadataResolver->toData(
            seoUsable: $this->extractSeoUsable($items),
        );

        $this->seoRendererExecutor->execute(
            seoMetadata: $seoMetadata,
        );
    }

    /**
     * SEO Renderer를 추가합니다.
     *
     * 런타임에 새로운 렌더러를 추가할 때 사용합니다.
     * 실제 등록은 SeoRendererExecutor에게 위임합니다.
     *
     * @param Renderer $renderer 추가할 Renderer 객체
     */
    public function addRenderer(Renderer $renderer): void
    {
        $this->seoRendererExecutor->add(
            renderer: $renderer,
        );
    }

    /**
     * SEO 처리를 실행하지 않도록 설정합니다.
     *
     * 이 메서드가 호출되면 import() 실행 시 메타 태그 생성 대신 noindex 설정이 적용됩니다.
     */
    public function notExec(): void
    {
        $this->executable = false;
    }

    /**
     * 전달된 아이템 목록에서 SeoUsable 객체를 하나 추출합니다.
     *
     * - 단일 객체 또는 배열 모두 허용
     * - 배열일 경우 첫 번째 SeoUsable 구현체를 반환
     * - 없으면 null 반환
     *
     * @param array<int, mixed>|SeoUsable $items 추출 대상 아이템
     *
     * @return SeoUsable|null 추출된 SeoUsable 객체
     */
    public function extractSeoUsable(array|SeoUsable $items): ?SeoUsable
    {
        if (! is_array($items)) {
            return $items;
        }

        foreach ($items as $item) {
            if ($item instanceof SeoUsable) {
                return $item;
            }
        }

        return null;
    }

    /**
     * 레거시 애플리케이션 계층이 기대하는 SEO 설정 진입점을 유지한다.
     */
    public function getSetting(): SeoSetting
    {
        return $this->seoSetting;
    }

    /**
     * SEO 메타 태그 생성 로직을 건너뛰어야 하는지 여부를 반환합니다.
     *
     * - true  : SEO 처리 비활성화 상태 (noindex만 적용)
     * - false : 정상적인 SEO 메타 생성 수행
     *
     * @return bool SEO 처리 스킵 여부
     */
    private function shouldNotExecute(): bool
    {
        return $this->executable === false;
    }
}
