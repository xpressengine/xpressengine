<?php

/**
 * Class XeWidget
 *
 * @category    Widget
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Widget\WidgetHandler;

/**
 * Class XeWidget
 *
 * 위젯(Widget) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static string|null getClassName(string $widgetId) 위젯 클래스명 조회
 * @method static string generateXml(string $element, array $inputs) 위젯 XML 생성
 * @method static mixed render(string $widgetId, array $args = []) 위젯 렌더링
 * @method static mixed setup(string $widgetId, array $configs = []) 위젯 설정 폼 렌더링
 * @method static array getAll(?callable $filter = null) 모든 위젯 조회
 * @method static string generateCode(string $widgetId, array $inputs) 위젯 코드 생성
 *
 * @see WidgetHandler
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeWidget extends Facade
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
        return WidgetHandler::class;
    }
}
