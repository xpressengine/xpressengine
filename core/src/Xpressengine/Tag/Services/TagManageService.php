<?php

/**
 * Class TagManageService
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Services;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;
use Xpressengine\Tag\Actions\ManageTagAction;

/**
 * Class TagManageService
 *
 * action 클래스를 직접 노출하지 않고 태그 쓰기 서비스 경계를 제공한다.
 *
 * - 외부 호출부가 action 구현 세부를 알지 않고도 태그 쓰기 use case에 접근하게 한다.
 * - 실제 태그 정규화와 동기화 orchestration은 action 계층에 위임한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class TagManageService
{
    /**
     * 태그 쓰기 orchestration을 담당하는 action을 주입한다.
     */
    public function __construct(
        private ManageTagAction $manageTagAction,
    ) {
    }

    /**
     * 태그 집합 갱신 요청을 action 계층으로 그대로 위임한다.
     *
     * @throws Throwable 태그 생성 또는 동기화 트랜잭션 실패를 호출부에 그대로 전달한다.
     */
    public function set(string|int $taggableId, array $words = [], ?string $instanceId = null): EloquentCollection
    {
        return $this->manageTagAction->set(
            $taggableId,
            $words,
            $instanceId,
        );
    }
}
