<?php

/**
 * Class HtmlRenderingBefore
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Class HtmlRenderingBefore
 *
 * HtmlPresenter가 skin/theme 렌더링을 시작하기 전에 외부 확장점에 현재 view 경계를 알린다.
 *
 * [설계 의도]
 * - 외부에서 직접 생성하지 못하게 해 이벤트 생성 경로를 명확히 한다.
 * - 렌더링 전후 이벤트의 생성 패턴을 일관되게 유지한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Events
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HtmlRenderingBefore
{
    use Dispatchable;
    use SerializesModels;

    /**
     * 외부 직접 생성을 막고 static factory를 통해서만 생성한다.
     */
    private function __construct(
        public string $view,
        public ?string $skinTargetId,
    ) {
    }

    /**
     * 렌더링 시작 직전 상태를 담은 이벤트 인스턴스를 생성한다.
     */
    public static function make(string $view, ?string $skinTargetId): self
    {
        return new self($view, $skinTargetId);
    }
}
