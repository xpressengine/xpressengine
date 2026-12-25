<?php

/**
 * Class PresenterRendered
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
 * Class PresenterRendered
 *
 * Presenter가 HTML 결과를 생성한 직후 이벤트를 전달한다.
 *
 * 완료 이벤트보다 앞선 시점의 결과 문자열을 노출한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Events\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PresenterRendered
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
