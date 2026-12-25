<?php

/**
 * Class PresenterRenderStarting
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
 * Class PresenterRenderStarting
 *
 * Presenter 렌더링 시작 시점 이벤트를 전달한다.
 *
 * HTML 생성 전에 layout 입력(data/options) 원본을 노출한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Events\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class PresenterRenderStarting
{
    /**
     * @param class-string<PresenterInterface> $presenterClass
     * @param array<int, mixed> $data
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $presenterClass,
        public array $data,
        public array $options,
    ) {
    }
}
