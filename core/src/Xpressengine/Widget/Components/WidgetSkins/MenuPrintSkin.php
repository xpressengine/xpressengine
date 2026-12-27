<?php

/**
 * Class MenuPrintSkin
 *
 * @category    Skins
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
 * Class MenuPrintSkin
 *
 * 메뉴 출력 위젯의 기본 Blade view와 재귀 include 경로를 제공하는 스킨이다.
 *
 * @category    Skins
 * @package     Xpressengine\Widget\Components\WidgetSkins
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuPrintSkin extends GenericSkin
{
    /**
     * 메뉴 출력 위젯과 연결되는 공개 skin component id다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@menuPrint/skin/xpressengine@default';

    /**
     * skin 선택 UI에 표시할 이름이다.
     */
    private const string COMPONENT_NAME = 'Menu print default skin';

    /**
     * skin 목록에서 노출할 설명 문구다.
     * 레거시 metadata 계약상 빈 설명을 유지한다.
     */
    private const string COMPONENT_DESCRIPTION = '';

    /**
     * GenericSkin이 렌더링할 Blade view namespace다.
     */
    private const string VIEW_PATH = 'widget.widgets.menuPrint';

    /**
     * ComponentTrait가 레지스트리 호환을 위해 읽는 static component id 값이다.
     */
    protected static string $id = self::COMPONENT_ID;

    /**
     * ComponentTrait가 title/description 조회에 사용하는 component metadata다.
     *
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
     * SupportInfoTrait와 GenericSkin이 사용하는 component root path다.
     *
     * @var string
     */
    protected static $path = self::VIEW_PATH;

    /**
     * view path 자체가 최종 view namespace라 별도 viewDir을 사용하지 않는다.
     *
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

    /**
     * Blade include에서 사용할 view namespace를 반환한다.
     */
    public static function getPath(): string
    {
        return self::$path;
    }
}
