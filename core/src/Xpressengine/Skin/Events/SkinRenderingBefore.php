<?php

/**
 * Class SkinRenderingBefore
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Xpressengine\Skin\Constructs\AbstractSkin;

/**
 * Class SkinRenderingBefore
 *
 * 스킨 렌더링 진입 직전에 확장 지점을 제공하는 도메인 이벤트다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Xpressengine\Skin\Constructs\GenericSkin::render()
 */
final class SkinRenderingBefore
{
    use Dispatchable;
    use SerializesModels;

    /**
     * 이벤트 발행 시점의 skin 인스턴스 문맥이다.
     */
    public function __construct(
        public AbstractSkin $skin,
    ) {
    }
}
