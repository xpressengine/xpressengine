<?php

/**
 * Class EditorRendering
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Events;

use Xpressengine\Editor\Constructs\AbstractEditor;

/**
 * Class EditorRendering
 *
 * Editor 렌더링 직전에 발행되는 이벤트다.
 *
 * - Editor HTML이 생성되기 전에 필요한 프론트엔드 자산 등록 지점을 제공한다.
 * - 문자열 hook 이름 대신 타입이 명확한 이벤트 payload로 Editor 인스턴스를 전달한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorRendering
{
    /**
     * 렌더링 직전 공통 asset 등록이 필요한 Editor 인스턴스를 listener payload로 전달한다.
     */
    public function __construct(
        public AbstractEditor $editor,
    ) {
    }
}
