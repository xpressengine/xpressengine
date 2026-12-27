<?php

/**
 * Class ColumnContentElementCreated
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

use Spatie\Html\Elements\Element;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;

/**
 * Class ColumnContentElementCreated
 *
 * Column wrapper 생성 직후 이벤트를 전달한다.
 *
 * 렌더 직렬화 전에 column element와 계산 입력(grid/options)을 노출한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Events\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ColumnContentElementCreated
{
    /**
     * @param class-string<PresenterInterface> $presenterClass
     * @param array<string, mixed> $grid
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $presenterClass,
        public Element $element,
        public array $grid,
        public array $options,
    ) {
    }
}
