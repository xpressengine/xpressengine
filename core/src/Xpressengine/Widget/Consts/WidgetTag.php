<?php

/**
 * Class WidgetTag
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
 * Class WidgetTag
 *
 * Widget XML 태그 계약을 한 곳에서 관리한다.
 *
 * XML 생성, 파싱, HTMLPurifier 등록에서 공유하는 태그명을 한 곳에 모은다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetTag
{
    /**
     * 새로 저장하는 Widget XML의 기본 태그명이다.
     */
    public const string CURRENT = 'xe-widget';

    /**
     * HTMLPurifier가 Widget 태그 허용 규칙을 식별할 때 사용하는 모듈명이다.
     */
    public const string HTML_PURIFIER_MODULE = 'XeWidget';

    /**
     * 태그 상수 집합이므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }

    /**
     * 현재 widget 태그를 찾는 정규식 패턴을 반환한다.
     *
     * @return non-empty-string
     */
    public static function xmlPattern(): string
    {
        return sprintf(
            '/<%1$s\b[^>]*?(?:\/>|>.*?<\/%1$s>)/s',
            preg_quote(self::CURRENT, '/'),
        );
    }
}
