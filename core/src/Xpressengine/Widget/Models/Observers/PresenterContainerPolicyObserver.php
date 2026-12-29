<?php

/**
 * Class PresenterContainerPolicyObserver
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Observers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Models\Observers;

use Xpressengine\Widget\Models\WidgetBox;

/**
 * Class PresenterContainerPolicyObserver
 *
 * WidgetBox presenter 변경 시 container 정책과 content 구조를 동기화한다.
 *
 * 모델이 presenter별 저장 shape를 직접 감지하지 않게 하고, 저장 직전 보정 타이밍만 observer가 잡는다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Observers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterContainerPolicyObserver
{
    /**
     * 테스트/호출 포인트에서도 저장 이벤트를 기준으로 책임을 동일하게 보장한다.
     *
     * presenter 정책 정합성은 "저장 직전"에서만 유지하면 되므로
     * 저장 이벤트 단일 진입점을 `saving`으로 둔다.
     */
    public function saving(WidgetBox $widgetBox): void
    {
        $widgetBox->syncContentStructureToPresenter();
    }
}
