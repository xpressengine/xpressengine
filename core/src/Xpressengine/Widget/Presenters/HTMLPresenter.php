<?php

/**
 * Class HTMLPresenter
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Presenters;

use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;

/**
 * Class HTMLPresenter
 *
 * 이미 생성된 HTML 문자열을 presenter 계약으로 감싼다.
 *
 * 렌더링 과정을 다시 수행하지 않고, 외부에서 준비한 HTML을
 * PresenterInterface 반환 타입에 맞춰 전달해야 할 때 사용한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class HTMLPresenter implements PresenterInterface
{
    /**
     * 위젯 렌더링 파이프라인에서 최종 출력할 HTML 문자열을 보관한다.
     */
    public function __construct(
        private string $html,
    ) {
    }

    /**
     * 주입된 HTML 문자열을 그대로 반환한다.
     */
    public function render(): string
    {
        return $this->html;
    }
}
