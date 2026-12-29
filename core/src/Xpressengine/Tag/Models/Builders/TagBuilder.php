<?php

/**
 * Class TagBuilder
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Models\Builders;

use XeSite;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Tag\Models\Tag;

/**
 * Class TagBuilder
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @extends Builder<Tag>
 */
final class TagBuilder extends Builder
{
    public function whereWordsIn(array $words): self
    {
        if ($words === []) {
            return $this->whereRaw('1 = 0');
        }

        $column = $this->getModel()->getConnection()->getDriverName() === 'sqlite'
            ? '`word` COLLATE BINARY'
            : 'BINARY `word`';
        $placeholders = implode(', ', array_fill(0, count($words), '?'));

        return $this->whereRaw(sprintf('%s IN (%s)', $column, $placeholders), $words);
    }

    public function byInstance(string $instanceId): self
    {
        return $this->where(
            column: $this->getModel()->getTable().'.instance_id',
            operator: '=',
            value: $instanceId,
        );
    }

    public function joinedTaggables(string $type = 'inner'): self
    {
        $model = $this->getModel();
        $pivot = $model->getTaggablesTable();
        $table = $model->getTable();

        return $this->join($pivot, function ($join) use ($pivot, $table): void {
            $join->on($pivot.'.tag_id', '=', $table.'.id')
                ->on($pivot.'.site_key', '=', $table.'.site_key')
                ->where($pivot.'.site_key', '=', XeSite::getCurrentSiteKey());
        }, null, null, $type);
    }

    public function popular(): self
    {
        $table = $this->getModel()->getTable();

        return $this->orderBy($table.'.count', 'desc')->orderBy($table.'.id', 'desc');
    }
}
