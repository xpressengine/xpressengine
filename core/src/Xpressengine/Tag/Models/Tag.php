<?php

/**
 * Class Tag
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Models;

use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Query\Builder;
use XeSite;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Tag\Models\Builders\TagBuilder;

/**
 * Class Tag
 *
 * 정규화된 태그 행과 태그 조회 scope를 함께 제공하는 도메인 모델이다.
 *
 * Columns
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property int $id 태그 ID
 * @property string|null $instance_id 인스턴스 ID
 * @property string $word 태그 원문
 * @property string $decomposed 자동 완성용 분해 문자열
 * @property int $count 동일 태그 등록 횟수
 * @property string|null $site_key 멀티 사이트 지원용 사이트 키
 *
 * @see \Xpressengine\Migrations\TagMigration;
 */
class Tag extends DynamicModel
{
    /** @use HasBuilder<TagBuilder> */
    use HasBuilder;

    protected static string $builder = TagBuilder::class;

    /**
     * 태그와 대상 엔티티를 연결하는 pivot 테이블 이름을 상수로 고정한다.
     */
    private const string TAGGABLE_TABLE = 'taggables';

    /**
     * 태그 원본 행을 저장하는 기본 테이블을 고정한다.
     */
    protected $table = 'tags';

    /**
     * 태그 도메인은 생성/수정 시각을 관리하지 않으므로 Eloquent 자동 timestamp를 끈다.
     */
    public $timestamps = false;

    /**
     * 기본 키를 문자열로 캐스팅하지 않도록 정수 키 타입을 유지한다.
     */
    protected $keyType = 'int';

    /**
     * 외부 입력이 식별자와 집계 count를 직접 덮어쓰지 못하게 보호한다.
     *
     * @var array<int, string>
     */
    protected $guarded = [
        'id',
        'count',
    ];

    /**
     * Eloquent 모델이 아닌 raw pivot 쓰기/조회에 사용할 query builder를 연다.
     */
    public static function taggablesQuery(): Builder
    {
        $model = new self();
        $taggablesTable = $model->getTaggablesTable();

        return $model->getConnection()->table(
            $taggablesTable,
        )->where('site_key', '=', XeSite::getCurrentSiteKey());
    }

    /**
     * 태그와 태깅 대상이 공유하는 pivot 테이블 이름을 단일 진입점으로 노출한다.
     */
    public function getTaggablesTable(): string
    {
        return self::TAGGABLE_TABLE;
    }
}
