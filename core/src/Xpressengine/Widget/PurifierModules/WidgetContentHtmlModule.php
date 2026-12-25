<?php

/**
 * Class WidgetContentHtmlModule
 *
 * @category    Widget
 * @package     Xpressengine\Widget\PurifierModules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\PurifierModules;

use HTMLPurifier_HTMLModule;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Consts\WidgetTag;

/**
 * Class WidgetContentHtmlModule
 *
 * HTML 정제 단계에서 Widget 태그 허용 규칙을 제공한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\PurifierModules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetContentHtmlModule extends HTMLPurifier_HTMLModule
{
    /**
     * Widget 저장 태그에서 허용할 XML attribute와 purifier 타입 매핑이다.
     *
     * @var array<string, string>
     */
    private const array ALLOWED_ATTRIBUTES = [
        WidgetAttribute::ID => 'ID',
        WidgetAttribute::SKIN_ID => 'ID',
        WidgetAttribute::TITLE => 'Text',
    ];

    /**
     * HTMLPurifier 모듈 식별자는 기존 Widget purifier 이름과 호환되어야 한다.
     */
    public $name = WidgetTag::HTML_PURIFIER_MODULE;

    /**
     * Widget 저장 태그를 HTMLPurifier HTMLDefinition에 등록한다.
     *
     * @see http://htmlpurifier.org/doxygen/html/classHTMLPurifier__Config.html
     */
    public function setup(mixed $config): void
    {
        $this->addElement(
            WidgetTag::CURRENT,
            'Block',
            'Empty',
            'Common',
            self::ALLOWED_ATTRIBUTES,
        );
    }
}
