<?php

/**
 * Class FetchTaggablesAction
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Actions;

use Illuminate\Support\Collection as SupportCollection;
use Xpressengine\Tag\Models\Tag;

/**
 * Class FetchTaggablesAction
 *
 * taggable relation raw 조회를 별도 action 경계로 분리한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class FetchTaggablesAction
{
    /**
     * 태그에 연결된 raw pivot 행을 그대로 반환한다.
     */
    public function byTag(string|int $tagId): SupportCollection
    {
        return Tag::taggablesQuery()
            ->where(column: 'tag_id', operator: '=', value: $tagId)
            ->get();
    }
}
