<?php

/**
 * Class XeWidgetBox
 *
 * @category    WidgetBox
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class XeWidgetBox
 *
 * 위젯 박스(WidgetBox) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static Builder query()
 * @method static WidgetBox|null find(string $id)
 * @method static WidgetBox create(array $data, string|null $siteKey = null)
 * @method static WidgetBox update(WidgetBox|string $widgetBox, array $widgetBoxData = [])
 * @method static void delete(WidgetBox|string $widgetBox)
 * @method static void addPresenter(string $presenterClass)
 * @method static array getPresenters()
 *
 * @see WidgetBoxHandler
 *
 * @category    WidgetBox
 * @package     Xpressengine\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeWidgetBox extends Facade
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
        return WidgetBoxHandler::class;
    }
}
