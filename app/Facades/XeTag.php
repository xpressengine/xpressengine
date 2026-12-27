<?php

/**
 * Class XeTag
 *
 * @category    Tag
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Tag\TagHandler;

/**
 * Class XeTag
 *
 * 태그(Tag) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static EloquentCollection set(string|int $taggableId, array $words = [], ?string $instanceId = null) 태그 설정 및 동기화
 * @method static EloquentCollection similar(string $string, int $take = 15, ?string $instanceId = null) 유사 태그 검색
 * @method static array similarWord(string $string, int $take = 15, ?string $instanceId = null) 유사 태그 단어 목록 검색
 * @method static EloquentCollection fetchPopularPeriod(mixed $since, mixed $until = null, ?string $instanceId = null, int $take = 15) 기간별 인기 태그 조회
 * @method static EloquentCollection fetchByTaggable(string|int $taggableId, ?string $instanceId = null) 대상별 태그 조회
 * @method static EloquentCollection fetchAttachedTags(string $taggableId, ?string $instanceId = null) 대상에 연결된 태그 목록 조회
 *
 * @see TagHandler
 *
 * @category    Tag
 * @package     Xpressengine\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeTag extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return TagHandler::class;
    }
}
