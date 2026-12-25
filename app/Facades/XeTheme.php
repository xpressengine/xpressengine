<?php

/**
 * Class XeTheme
 *
 * @category    Theme
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Closure;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class XeTheme
 *
 * 테마(Theme) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static ViewFactory getViewFactory() 뷰 팩토리 반환
 * @method static void setMobileResolver(Closure $callback) 모바일 리졸버 설정
 * @method static string getCacheFilePath(string $themeFilePath) 캐시 파일 경로 조회
 * @method static bool hasCache(string $themeFilePath) 캐시 존재 여부 확인
 * @method static Closure getMobileResolver() 모바일 리졸버 조회
 * @method static void selectThemeIdentifier(string $themeIdentifier) 테마 식별자 선택
 * @method static void selectTheme(string $id) 테마 선택
 * @method static void selectSiteTheme($mode = null) 사이트 테마 선택
 * @method static void selectBlankTheme() 빈 테마 선택
 * @method static void deselectTheme() 테마 선택 해제
 * @method static ThemeEntity|null getSelectedTheme() 선택된 테마 조회
 * @method static ThemeEntity|null getTheme(string $themeIdentifier) 테마 조회
 *
 * @see ThemeHandler
 *
 * @category    Theme
 * @package     Xpressengine\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeTheme extends Facade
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
        return ThemeHandler::class;
    }
}
