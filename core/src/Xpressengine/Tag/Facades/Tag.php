<?php

/**
 * Class Tag
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Facades;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Tag\TagHandler;

/**
 * Class Tag
 *
 * 레거시 `xe.tag` 바인딩을 정적 facade로 노출한다.
 *
 * @method static EloquentCollection set(string|int $taggableId, array $words = [], ?string $instanceId = null)
 * @method static EloquentCollection fetchByTaggable(string|int $taggableId, ?string $instanceId = null)
 * @method static SupportCollection fetchByTag(string|int $tagId)
 * @method static EloquentCollection fetchPopular(?string $instanceId = null, int $take = 15)
 * @method static EloquentCollection fetchPopularWhole(int $take = 15)
 * @method static EloquentCollection fetchPopularPeriod(mixed $since, mixed $until = null, ?string $instanceId = null, int $take = 15)
 * @method static EloquentCollection fetchPopularPeriodWhole(mixed $since, mixed $until = null, int $take = 15)
 * @method static EloquentCollection fetchAttachedTags(string|int $taggableId, ?string $instanceId = null)
 * @method static EloquentCollection similar(string $string, int $take = 15, ?string $instanceId = null)
 * @method static array similarWord(string $string, int $take = 15, ?string $instanceId = null)
 *
 * @see TagHandler
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Tag extends Facade
{
    /**
     * 문자열 alias 대신 실제 핸들러 타입 바인딩을 직접 가리킨다.
     */
    protected static function getFacadeAccessor(): string
    {
        return TagHandler::class;
    }
}
