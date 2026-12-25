<?php

/**
 * Class Log
 *
 * @category    Log
 * @package     Xpressengine\Log\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\App;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Log\Resolvers\Contracts\LogDetailResolver;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Models\UnknownUser;
use Xpressengine\User\Models\User;

/**
 * Class Log
 *
 * 관리자 감사 로그 레코드를 표현하는 Eloquent 모델이다.
 *
 * Columns
 *
 * @category    Log
 * @package     Xpressengine\Log\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property string $id
 * @property string $type
 * @property string $user_id
 * @property string $method
 * @property string $url
 * @property array $parameters
 * @property string $summary
 * @property array $data
 * @property string|null $target_id
 * @property string $ipaddress
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $site_key
 *
 * Accessors
 * @property-read string|null $detail
 *
 * Relations
 * @property-read \Xpressengine\User\Models\User|null $user
 */
final class Log extends DynamicModel
{
    /**
     * admin_log 기본키는 문자열 기반 식별자를 사용하므로 자동 증가를 비활성화한다.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * 감사 로그를 저장하는 물리 테이블명.
     *
     * @var string
     */
    protected $table = 'admin_log';

    /**
     * 동적 스키마 확장을 사용하지 않는 정적 모델임을 명시한다.
     *
     * @var bool
     */
    protected $dynamic = false;

    /**
     * 생성/수정 시각 컬럼(created_at/updated_at)을 유지한다.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * 기본키는 문자열 타입으로 취급한다.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $appends = [];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'user_id',
        'method',
        'url',
        'parameters',
        'summary',
        'data',
        'target_id',
        'ipaddress',
        'created_at',
        'site_key',
    ];

    /**
     * 로그를 생성한 사용자와의 연관을 반환한다.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 사용자 연관이 비어 있으면 UnknownUser를 반환해 호출부의 null 분기를 줄인다.
     */
    public function getUser(): User|UnknownUser
    {
        $user = $this->user()->getResults();

        return $user instanceof User ? $user : new UnknownUser();
    }

    /**
     * JSON 성격 필드를 배열로 캐스팅해 호출부가 일관된 타입으로 접근하게 한다.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'data' => 'array',
        ];
    }

    /**
     * detail 접근자 값을 resolver로 계산한다.
     *
     * - resolver가 없으면 null을 반환해 상세 표현을 생략한다.
     */
    protected function detail(): Attribute
    {
        return Attribute::get(
            function (): ?string {
                if (! app()->bound(LogDetailResolver::class)) {
                    return null;
                }

                /** @var LogDetailResolver $logDetailResolver */
                $logDetailResolver = App::make(LogDetailResolver::class);

                return $logDetailResolver->resolve($this);
            },
        );
    }

    /**
     * 모델 저장 라이프사이클에서 site_key 기본값을 보정한다.
     *
     * - 다중 사이트 환경에서 site_key 누락 저장을 방지한다.
     */
    protected static function boot(): void
    {
        parent::boot();

        $currentSiteKeyResolver = function (self $model): void {
            if ($model->getAttribute('site_key') === null) {
                $currentSiteKey = App::make(SiteHandler::class)->getCurrentSiteKey();

                $model->setAttribute('site_key', $currentSiteKey);
            }
        };

        self::creating($currentSiteKeyResolver);
        self::updating($currentSiteKeyResolver);
        self::saving($currentSiteKeyResolver);
    }
}
