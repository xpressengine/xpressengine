<?php

/**
 * Class EditorOptionBuilt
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
 * Class EditorOptionBuilt
 *
 * Editor 옵션 조립이 완료된 직후 발행되는 이벤트다.
 *
 * - 옵션 생성 이후에 필요한 후속 확장 지점을 제공한다.
 * - 문자열 hook 이름 대신 타입이 명확한 이벤트 payload로 Editor 인스턴스를 전달한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorOptionBuilt
{
    /**
     * 옵션 생성 후 후처리가 필요한 Editor 인스턴스를 listener payload로 전달한다.
     */
    public function __construct(
        public AbstractEditor $editor,
    ) {
    }
}
