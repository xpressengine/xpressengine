<?php

/**
 * Class EditorContentHtmlModule
 *
 * @category    Editor
 * @package     Xpressengine\Editor\PurifierModules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\PurifierModules;

use HTMLPurifier_HTMLModule;

/**
 * Class EditorContentHtmlModule
 *
 * Editor 콘텐츠에서 XE 런타임이 해석해야 하는 HTML 속성 허용 규칙을 제공한다.
 *
 * - 첨부 파일, 미디어, EditorTool 식별에 필요한 `data-*`, `xe-*` 속성을 HTMLPurifier 허용 목록에 추가한다.
 * - 콘텐츠 정제 단계에서 XE 에디터가 후처리해야 하는 메타데이터만 보존한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\PurifierModules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorContentHtmlModule extends HTMLPurifier_HTMLModule
{
    /**
     * HTMLPurifier Core collection에 병합할 Editor 전용 허용 속성이다.
     */
    public const array EDITOR_CONTENT_ATTRIBUTES = [
        // 첨부 파일/미디어 후처리에 필요한 식별자다.
        'data-id' => 'Text',
        'data-media-id' => 'Text',
        'xe-file-id' => 'Text',

        // EditorTool 컴파일 단계에서 원본 tool payload를 다시 찾기 위해 보존한다.
        'xe-tool-id' => 'Text',
        'xe-tool-data' => 'CDATA',
    ];

    /**
     * HTMLPurifier module registry에 노출되는 고유 module 이름이다.
     *
     * @var string
     */
    public $name = 'XeEditorContentHtmlModule';

    /**
     * HTMLPurifier가 동적으로 읽는 attribute collection 정의다.
     *
     * @var array<string, array<string, string>>
     */
    public $attr_collections = [
        'Core' => self::EDITOR_CONTENT_ATTRIBUTES,
    ];
}
