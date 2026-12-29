<?php

/**
 * Class WidgetBoxHistory
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Models;

use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Models\Concerns\EnrichesWidgetBoxEditorData;
use Xpressengine\Widget\Models\Concerns\ResolvesWidgetPresenter;

/**
 * Class WidgetBoxHistory
 *
 * WidgetBox 변경 전 상태를 저장하는 이력 모델이다.
 *
 * WidgetBox content/options 이전 값을 복원 가능한 형태로 보관한다.
 * 조회 범위는 원본 WidgetBox id와 site_key 조합으로 제한한다.
 *
 * Columns
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property int $id
 * @property string $widgetbox_id
 * @property string $site_key
 * @property array<int|string, mixed> $content
 * @property array<string, mixed> $options
 * @property \Illuminate\Support\Carbon|null $created_at
 *
 * @method static Builder<static> whereWidgetbox(WidgetBox $widgetBox)
 */
final class WidgetBoxHistory extends DynamicModel
{
    use EnrichesWidgetBoxEditorData;
    use ResolvesWidgetPresenter;

    /**
     * WidgetBoxHistory 저장 테이블명 상수.
     *
     * @var string
     */
    public const string TABLE = 'widgetbox_history';

    /**
     * history row는 갱신 시각 컬럼을 별도로 사용하지 않는다.
     *
     * @var null
     */
    public const ?string UPDATED_AT = null;

    /**
     * history id는 auto increment 정수 키를 사용한다.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * created_at 기록을 포함한 timestamp 저장을 사용한다.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * 모델이 매핑되는 실제 테이블명.
     *
     * @var string
     */
    protected $table = self::TABLE;

    /**
     * history row 기본키 컬럼명.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        WidgetBoxField::WIDGETBOX_ID,
        WidgetBoxField::SITE_KEY,
        WidgetBoxField::CONTENT,
        WidgetBoxField::OPTIONS,
    ];

    /**
     * history row가 참조하는 원본 WidgetBox id를 반환한다.
     */
    public function getWidgetBoxId(): string|int|null
    {
        $widgetBoxId = $this->getAttribute(
            WidgetBoxField::WIDGETBOX_ID,
        );

        if (! is_string($widgetBoxId) && ! is_int($widgetBoxId)) {
            return null;
        }

        if (is_string($widgetBoxId) && blank($widgetBoxId)) {
            return null;
        }

        return $widgetBoxId;
    }

    /**
     * history row가 속한 site_key를 반환한다.
     */
    public function getSiteKey(): ?string
    {
        return $this->normalizeIdentityValue(
            $this->getAttribute(WidgetBoxField::SITE_KEY),
        );
    }

    /**
     * 이전 시점의 content snapshot을 배열로 반환한다.
     */
    public function getContent(): array
    {
        $content = $this->getAttribute(WidgetBoxField::CONTENT);

        return is_array($content) ? $content : [];
    }

    /**
     * 이전 시점의 options snapshot을 배열로 반환한다.
     *
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        $options = $this->getAttribute(WidgetBoxField::OPTIONS);

        return is_array($options) ? $options : [];
    }

    /**
     * 이력 options에 기록된 presenter class-string을 반환한다.
     */
    public function getPresenter(): string
    {
        return $this->resolvePresenterFromOptions($this->getOptions());
    }

    /**
     * 이력 저장 당시의 container 지원 여부를 반환한다.
     */
    public function isSupportContainer(): bool
    {
        $options = $this->getOptions();

        $supportsContainerByPresenter = $this->isPresenterSupportingContainer(
            $this->resolvePresenterFromOptions($options),
        );

        return $this->resolveSupportContainerFromOptions(
            $options,
            $supportsContainerByPresenter,
        );
    }

    /**
     * 원본 WidgetBox와 같은 id/site_key를 가진 이력만 조회하도록 범위를 제한한다.
     *
     * [#scope]
     * history id 자체는 auto increment라서, 원본 aggregate를 찾을 때는 widgetbox_id와 site_key를 함께 써야 사이트 간 충돌을 막을 수 있다.
     * scope 이름(`whereWidgetbox`)은 기존 호출 호환을 위해 유지한다.
     */
    public function scopeWhereWidgetbox(Builder $query, WidgetBox $widgetBox): Builder
    {
        $identity = $this->resolveWidgetBoxIdentity($widgetBox);

        if ($identity === null) {
            return $this->applyEmptyIdentityScope($query);
        }

        return $this->applyIdentityScope(
            $query,
            $identity,
        );
    }

    /**
     * history payload JSON 컬럼을 배열 계약으로 직렬화/역직렬화한다.
     */
    protected function casts(): array
    {
        return [
            WidgetBoxField::CONTENT => 'array',
            WidgetBoxField::OPTIONS => 'array',
        ];
    }

    /**
     * @return array{
     *     widgetbox_id: string,
     *     site_key: string
     * }|null
     */
    private function resolveWidgetBoxIdentity(WidgetBox $widgetBox): ?array
    {
        $resolvedWidgetBoxId = $this->normalizeIdentityValue(
            $widgetBox->getKey(),
        );

        if ($resolvedWidgetBoxId === null) {
            return null;
        }

        $resolvedSiteKey = $this->normalizeIdentityValue(
            $widgetBox->getSiteKey(),
        );

        if ($resolvedSiteKey === null) {
            return null;
        }

        return [
            WidgetBoxField::WIDGETBOX_ID => $resolvedWidgetBoxId,
            WidgetBoxField::SITE_KEY => $resolvedSiteKey,
        ];
    }

    /**
     * @param array{
     *     widgetbox_id: string,
     *     site_key: string
     * } $identity
     */
    private function applyIdentityScope(Builder $query, array $identity): Builder
    {
        return $query
            ->where(WidgetBoxField::WIDGETBOX_ID, '=', $identity[WidgetBoxField::WIDGETBOX_ID])
            ->where(WidgetBoxField::SITE_KEY, '=', $identity[WidgetBoxField::SITE_KEY]);
    }

    /**
     * 식별자가 유효하지 않은 경우 결과가 없도록 scope를 고정한다.
     */
    private function applyEmptyIdentityScope(Builder $query): Builder
    {
        return $query->whereRaw('1 = 0');
    }

    /**
     * id/site_key 후보를 non-empty 문자열 식별자로 정규화한다.
     */
    private function normalizeIdentityValue(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }
}
