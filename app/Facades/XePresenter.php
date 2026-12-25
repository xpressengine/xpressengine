<?php

/**
 * Class XePresenter
 *
 * @category    Presenter
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Closure;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Factory;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Presenter\Redirector;
use Xpressengine\Presenter\RedirectResponse;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class XePresenter
 *
 * 프레젠터(Presenter) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 * 뷰 렌더링, 프론트엔드 리소스 관리 등을 담당합니다.
 *
 * @method static Factory getViewFactory() ViewFactory 반환
 * @method static HttpRequest getRequest() Request 인스턴스 반환
 * @method static InstanceConfig getInstanceConfig() 메뉴 설정 반환
 * @method static SkinHandler getSkinHandler() 스킨 핸들러 반환
 * @method static SettingsHandler getSettingsHandler() 설정 핸들러 반환
 * @method static ThemeHandler getThemeHandler() 테마 핸들러 반환
 * @method static void register(string $format, Closure $callback) 프레젠터 클래스 등록
 * @method static Presentable getPresenter(string $format) 렌더러 반환
 * @method static void setSkinTargetId(string $skinTargetId) 스킨 타겟 ID 설정
 * @method static void resetSkinTargetId() 스킨 타겟 ID 초기화 (skin 없이 테마로만 렌더링)
 * @method static void setSettingsSkinTargetId(string $skinTargetId) 설정 스킨 타겟 ID 설정
 * @method static void htmlRenderPartial(bool $partial = true) 렌더 방식을 content로 설정
 * @method static void htmlRenderPopup(bool $popup = true) 렌더 방식을 popup으로 설정
 * @method static mixed share(array<string, mixed>|string $key, mixed $value = null) 공유 데이터 추가
 * @method static array<string, mixed> getShared() 공유 데이터 반환
 * @method static Presentable make(?string $id, array $data = [], array $mergeData = [], bool $html = true, bool $api = false) 렌더러 반환
 * @method static Presentable makeApi(array $data = [], array $mergeData = []) API 지원 렌더러 반환
 * @method static Presentable makeAll(string $id, array $data = [], array $mergeData = []) API, HTML 모두 지원 렌더러 반환
 * @method static RedirectResponse|Redirector redirect(string|null $to = null, int $status = 302, array $headers = [], bool|null $secure = null, array $data = []) 리다이렉트 응답 반환
 * @method static string|null getId() 출력 ID 반환
 * @method static void setId(?string $id) 출력 ID 설정
 * @method static array<string, mixed> getData() 공유 데이터 반환
 * @method static void setData(array $data) 공유 데이터 설정
 * @method static string|null getSkinTargetId() 스킨 타겟 ID 반환
 * @method static bool getIsSettings() 설정 지원 여부 반환
 * @method static string getRenderType() 렌더 타입 반환
 * @method static void widgetParsing(bool $parse = true) 위젯 코드 변환 여부 설정
 * @method static bool isWidgetParsing() 위젯 코드 변환 여부 반환
 *
 * @see Presenter
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XePresenter extends Facade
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
        return Presenter::class;
    }
}
