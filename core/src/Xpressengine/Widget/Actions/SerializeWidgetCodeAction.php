<?php

/**
 * Class SerializeWidgetCodeAction
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Actions;

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Widget\Consts\WidgetTag;
use Xpressengine\Widget\WidgetFactory;
use Xpressengine\Widget\WidgetXmlSerializer;

/**
 * Class SerializeWidgetCodeAction
 *
 * Widget 설정 입력을 저장용 XML 코드로 직렬화한다.
 *
 * Widget 구현체의 `resolveSetting()` 규칙으로 입력을 먼저 정규화한다.
 * XML 문자열 생성은 WidgetXmlSerializer 경계에 위임한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SerializeWidgetCodeAction
{
    /**
     * Widget 생성과 XML 직렬화를 연결하는 조립 경계다.
     */
    public function __construct(
        private WidgetFactory $widgetFactory,
        private WidgetXmlSerializer $widgetXmlSerializer,
    ) {
    }

    /**
     * 사용자 입력 설정을 widget 규칙으로 정규화한 뒤 XML 코드로 변환한다.
     *
     * @param array<string, mixed> $inputs
     *
     * @throws BindingResolutionException
     * @throws \Xpressengine\Widget\Exceptions\InvalidWidgetClassException
     * @throws \Xpressengine\Widget\Exceptions\NotFoundWidgetException
     */
    public function serialize(string $widgetId, array $inputs): string
    {
        $widget = $this->widgetFactory->make(
            $widgetId,
        );

        return $this->widgetXmlSerializer->serialize(
            element: WidgetTag::CURRENT,
            inputs: $widget->resolveSetting($inputs),
        );
    }
}
