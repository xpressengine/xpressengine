<?php

/**
 * Class WelcomeMessageSkin
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\WidgetSkins
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\WidgetSkins;

use Xpressengine\Skin\Constructs\GenericSkin;

/**
 * Class WelcomeMessageSkin
 *
 * 환영 위젯의 기본 Blade view를 연결하는 core 제공 스킨이다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\WidgetSkins
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WelcomeMessageSkin extends GenericSkin
{
    /**
     * 환영 위젯과 연결되는 공개 skin component id다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@welcomeMessage/skin/xpressengine@default';

    /**
     * skin 선택 UI에 표시할 이름이다.
     */
    private const string COMPONENT_NAME = '기본 환영 위젯 스킨';

    /**
     * skin 목록에서 노출할 설명 문구다.
     */
    private const string COMPONENT_DESCRIPTION = 'Xpressengine의 기본 환영 위젯 스킨입니다';

    /**
     * GenericSkin이 렌더링할 Blade view namespace다.
     */
    private const string VIEW_PATH = 'widget.widgets.welcomeMessage';

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * @var array{
     *     name: string,
     *     description: string
     * }
     */
    protected static array $componentInfo = [
        'name' => self::COMPONENT_NAME,
        'description' => self::COMPONENT_DESCRIPTION,
    ];

    /**
     * @var string
     */
    protected static $path = self::VIEW_PATH;

    /**
     * @var string
     */
    protected static $viewDir = '';

    /**
     * 이 기본 스킨은 모바일과 데스크톱 렌더링을 모두 지원한다.
     * 하위호환을 위해 타입은 명시하지 않는다.
     *
     * @var array{
     *     support: array{
     *         mobile: bool,
     *         desktop: bool
     *     }
     * }
     */
    protected static $info = [
        'support' => [
            'mobile' => true,
            'desktop' => true,
        ],
    ];
}
