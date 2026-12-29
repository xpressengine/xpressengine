<?php

/**
 * Class PresenterRenderFinished
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Events\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Events\Presenter;

use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;

/**
 * Class PresenterRenderFinished
 *
 * Presenter 렌더링 lifecycle 종료 시점 이벤트를 전달한다.
 *
 * 결과 변경이 끝난 뒤 후처리 관찰 포인트를 노출한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Events\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PresenterRenderFinished
{
    /**
     * @param class-string<PresenterInterface> $presenterClass
     */
    public function __construct(
        public string $presenterClass,
        public string $content,
    ) {
    }
}
