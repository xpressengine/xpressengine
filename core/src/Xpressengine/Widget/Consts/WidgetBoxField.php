<?php

/**
 * Class WidgetBoxField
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

/**
 * Class WidgetBoxField
 *
 * WidgetBox/WidgetBoxHistory 저장 필드명을 관리한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxField
{
    /**
     * WidgetBox 기본키 필드명이다.
     */
    public const string ID = 'id';

    /**
     * WidgetBox 표시 제목 필드명이다.
     */
    public const string TITLE = 'title';

    /**
     * WidgetBox 레이아웃 저장 필드명이다.
     */
    public const string CONTENT = 'content';

    /**
     * WidgetBox 옵션 저장 필드명이다.
     */
    public const string OPTIONS = 'options';

    /**
     * 사이트 범위 구분 필드명이다.
     */
    public const string SITE_KEY = 'site_key';

    /**
     * WidgetBoxHistory의 원본 WidgetBox 참조 필드명이다.
     */
    public const string WIDGETBOX_ID = 'widgetbox_id';

    /**
     * presenter class-string 저장 키다.
     */
    public const string PRESENTER = 'presenter';

    /**
     * presenter의 container 지원 여부 저장 키다.
     */
    public const string SUPPORT_CONTAINER = 'supportContainer';

    /**
     * 필드명 상수 집합이므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }
}
