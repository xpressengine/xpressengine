<?php

/**
 * Class WidgetLayout
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Consts;

use Illuminate\Support\Arr;

/**
 * Class WidgetLayout
 *
 * WidgetBox 레이아웃 배열의 구조 키와 기본 출력 상수를 정의한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetLayout
{
    /**
     * container payload 내부 row 목록 키다.
     */
    public const string ROWS = 'rows';

    /**
     * row payload 내부 column 목록 키다.
     */
    public const string COLS = 'cols';

    /**
     * container/row/column wrapper 출력 옵션 키다.
     */
    public const string OPTIONS = 'options';

    /**
     * column payload 내부 widget 목록 키다.
     */
    public const string WIDGETS = 'widgets';

    /**
     * column grid breakpoint 설정 키다.
     */
    public const string GRID = 'grid';

    /**
     * wrapper HTML attribute map 키다.
     */
    public const string ATTRIBUTES = 'attributes';

    /**
     * container fluid 여부 옵션 키다.
     */
    public const string FLUID = 'fluid';

    /**
     * 고정폭 container wrapper 기본 class다.
     */
    public const string CONTAINER_CLASS = 'xe-container';

    /**
     * fluid container wrapper 기본 class다.
     */
    public const string CONTAINER_FLUID_CLASS = 'xe-container-fluid';

    /**
     * 편집기에서 표시할 widget 이름 보강 키다.
     */
    public const string WIDGET_NAME = 'widgetName';

    /**
     * 편집기에서 표시할 skin 이름 보강 키다.
     */
    public const string SKIN_NAME = 'skinName';

    /**
     * 편집기 캐시 갱신을 위한 refresh timestamp 키다.
     */
    public const string REFRESH_TIME = '_time';

    /**
     * 레이아웃 상수 집합이므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }

    /**
     * rows 키가 없으면 원본 노드를 반환하는 기존 배열 접근 API다.
     *
     * @param array<string, mixed> $layoutNode
     */
    public static function rowsNode(array $layoutNode): mixed
    {
        return Arr::get($layoutNode, self::ROWS, $layoutNode);
    }
}
