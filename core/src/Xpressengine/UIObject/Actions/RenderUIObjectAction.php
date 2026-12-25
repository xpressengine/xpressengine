<?php

/**
 * Class RenderUIObjectAction
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Actions;

use Illuminate\Support\HtmlString;
use Throwable;
use Xpressengine\UIObject\UIObjectFactory;

/**
 * Class RenderUIObjectAction
 *
 * UIObject 생성과 helper 출력 경계를 HTML 문자열 응답으로 변환한다.
 *
 * 전역 helper의 공개 API는 유지하면서, 오류 응답 정책은 UIObjectErrorResponseAction에 위임한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderUIObjectAction
{
    public function __construct(
        private UIObjectFactory $uiObjectFactory,
        private UIObjectErrorResponseAction $errorResponseAction,
    ) {
    }

    /**
     * 주어진 id 또는 alias에 대응하는 UIObject를 생성해 HtmlString으로 반환한다.
     *
     * @param array<string|int, mixed> $args
     *
     * @throws Throwable
     */
    public function render(string $id, array $args = []): HtmlString
    {
        try {
            return new HtmlString(
                $this->uiObjectFactory->make($id, $args)->toHtml(),
            );
        } catch (Throwable $throwable) {
            return $this->errorResponseAction->toResponse($throwable, $id);
        }
    }
}
