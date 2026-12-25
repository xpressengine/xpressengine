<?php

/**
 * Class XeSEO
 *
 * @category    Seo
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Seo\Renderers\Contracts\Renderer;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Seo\SeoSetting;
use Xpressengine\Seo\SeoUsable;

/**
 * Class XeSEO
 *
 * SEO(검색 엔진 최적화) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 * 메타 태그, 구조화된 데이터, 검색 엔진 최적화 관련 기능을 관리합니다.
 *
 * @method static void import(array<int, SeoUsable>|SeoUsable $items) SEO 데이터를 HTML 헤더에 출력
 * @method static void addRenderer(Renderer $renderer) SEO Renderer 추가
 * @method static SeoSetting getSetting() SEO 설정 조회
 * @method static void notExec() SEO 처리를 실행하지 않도록 설정
 * @method static SeoUsable|null extractSeoUsable(array<int, SeoUsable>|SeoUsable $items) 아이템 목록에서 SeoUsable 객체 추출
 *
 * @see SeoHandler
 *
 * @category    Seo
 * @package     Xpressengine\Seo
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeSEO extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return SeoHandler::class;
    }
}
