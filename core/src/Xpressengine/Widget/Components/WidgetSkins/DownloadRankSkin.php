<?php

/**
 * Class DownloadRankSkin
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

use Illuminate\Contracts\Support\Renderable;
use Xpressengine\Skin\Constructs\GenericSkin;

/**
 * Class DownloadRankSkin
 *
 * 다운로드 순위 위젯의 기본 Blade view를 연결하고 skin 설정 제목을 view data에 보강하는 스킨이다.
 *
 * @category    Skins
 * @package     Xpressengine\Widget\Components\WidgetSkins
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DownloadRankSkin extends GenericSkin
{
    /**
     * 다운로드 순위 위젯과 연결되는 공개 skin component id다.
     */
    private const string COMPONENT_ID = 'widget/xpressengine@downloadRank/skin/xpressengine@default';

    /**
     * skin 선택 UI에 표시할 이름이다.
     */
    private const string COMPONENT_NAME = '기본 다운로드 위젯 스킨';

    /**
     * skin 목록에서 노출할 설명 문구다.
     */
    private const string COMPONENT_DESCRIPTION = 'Xpressengine의 기본 다운로드 위젯 스킨입니다';

    /**
     * GenericSkin이 렌더링할 Blade view namespace다.
     */
    private const string VIEW_PATH = 'widget.widgets.downloadRank';

    /**
     * skin 설정 payload에서 title 값을 읽는 경로다.
     */
    private const string TITLE_ATTRIBUTE_KEY = '@attributes.title';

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
     * 설정에 저장된 제목을 view data에 병합한 뒤 기본 skin 렌더링을 수행한다.
     */
    public function render(): Renderable|string
    {
        $this->data = array_merge($this->data, [
            'title' => array_get($this->setting(), self::TITLE_ATTRIBUTE_KEY),
        ]);

        return parent::render();
    }
}
