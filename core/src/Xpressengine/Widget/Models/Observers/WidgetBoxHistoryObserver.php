<?php

/**
 * Class WidgetBoxHistoryObserver
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Observers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Models\Observers;

use Illuminate\Support\Arr;
use RuntimeException;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;

/**
 * Class WidgetBoxHistoryObserver
 *
 * WidgetBox 변경과 삭제 시 이력 테이블을 동기화한다.
 *
 * content/options 변경이 있을 때만 이전 저장값을 history row로 남긴다.
 * WidgetBox 삭제 시 같은 site_key/id에 연결된 이력도 함께 제거한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Observers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxHistoryObserver
{
    /**
     * @var array<int, string>
     */
    private const array WRITTEN_FIELDS = [
        WidgetBoxField::CONTENT,
        WidgetBoxField::OPTIONS,
    ];

    /**
     * WidgetBox 변경 전 content/options 값을 history row로 저장한다.
     *
     * history 기록은 현재 저장값이 아니라 raw original 기준으로 남겨야 "변경 전 상태"를 복원할 수 있다.
     */
    public function updating(WidgetBox $widgetBox): void
    {
        // history 테이블이 없거나 content/options 실질 변경이 없으면 이력 저장을 생략한다.
        if (! $widgetBox->getConnection()->getSchemaBuilder()->hasTable(WidgetBoxHistory::TABLE) || ! $this->hasWritableContentOrOptionsChanged($widgetBox)) {
            return;
        }

        $historyStoredData = $this->getHistoryStoredData($widgetBox);

        if (! $this->hasHistoryIdentity($historyStoredData)) {
            return;
        }

        $history = new WidgetBoxHistory();
        $history->setConnection($widgetBox->getConnectionName());
        $history->fill($historyStoredData);

        if (! $history->save()) {
            throw new RuntimeException('WidgetBox history could not be saved.');
        }
    }

    /**
     * WidgetBox 삭제 시 연결된 history snapshot도 함께 정리한다.
     */
    public function deleted(WidgetBox $widgetBox): void
    {
        if (! $widgetBox->getConnection()->getSchemaBuilder()->hasTable(WidgetBoxHistory::TABLE)) {
            return;
        }

        $resolvedIdentity = $this->resolveHistoryIdentityValues(
            $widgetBox->getKey(),
            $widgetBox->getSiteKey(),
        );

        if ($resolvedIdentity === null) {
            return;
        }

        [$widgetBoxId, $siteKey] = $resolvedIdentity;

        // 원본 WidgetBox가 사라지면 같은 site_key/id 이력도 orphan 데이터로 남지 않게 함께 제거한다.
        $widgetBox->getConnection()->table(WidgetBoxHistory::TABLE)
            ->where(WidgetBoxField::WIDGETBOX_ID, $widgetBoxId)
            ->where(WidgetBoxField::SITE_KEY, $siteKey)
            ->delete();
    }

    /**
     * content/options 원본 JSON과 현재 attribute 값이 달라졌는지 확인한다.
     *
     * dirty flag 대신 raw JSON 비교를 쓰는 이유는 cast된 array가 같은 의미라도 직렬화 결과가 달라질 수 있는 저장 경계를 직접 확인하기 위해서다.
     */
    private function hasWritableContentOrOptionsChanged(WidgetBox $widgetBox): bool
    {
        foreach (self::WRITTEN_FIELDS as $field) {
            $encodedValue = json_encode($widgetBox->getAttribute($field));
            $updatedValue = is_string($encodedValue) ? $encodedValue : '';

            $originalValue = (string) $widgetBox->getRawOriginal($field);

            if ($originalValue !== $updatedValue) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     *
     * WidgetBox 원본 row에서 history 전용 foreign key를 만들고, JSON 컬럼은 복원 가능한 배열 형태로 다시 풀어 저장한다.
     */
    private function getHistoryStoredData(WidgetBox $widgetBox): array
    {
        $writtenHistoryData = $widgetBox->getRawOriginal();

        $writtenHistoryData[WidgetBoxField::WIDGETBOX_ID] = Arr::get(
            $writtenHistoryData,
            WidgetBoxField::ID,
        );

        $writtenHistoryData[WidgetBoxField::CONTENT] = $this->decodeRawJsonColumn(
            Arr::get($writtenHistoryData, WidgetBoxField::CONTENT),
        );

        $writtenHistoryData[WidgetBoxField::OPTIONS] = $this->decodeRawJsonColumn(
            Arr::get($writtenHistoryData, WidgetBoxField::OPTIONS),
        );

        unset($writtenHistoryData[WidgetBoxField::ID]);

        return $writtenHistoryData;
    }

    /**
     * @return array<string, mixed>|null
     *
     * history row에 저장할 JSON 원본 컬럼 값을 배열로 복원한다.
     * 비문자열/빈 문자열/유효하지 않은 JSON이면 null로 수렴시켜 저장 경계를 단순화한다.
     */
    private function decodeRawJsonColumn(mixed $value): ?array
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $decoded = json_decode($value, associative: true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $historyStoredData
     *
     * history 저장 payload에 이력 식별자(widgetbox_id/site_key)가 모두 유효한지 확인한다.
     */
    private function hasHistoryIdentity(array $historyStoredData): bool
    {
        $resolvedIdentity = $this->resolveHistoryIdentityValues(
            Arr::get($historyStoredData, WidgetBoxField::WIDGETBOX_ID),
            Arr::get($historyStoredData, WidgetBoxField::SITE_KEY),
        );

        return $resolvedIdentity !== null;
    }

    /**
     * @return array{
     *     0: string,
     *     1: string
     * }|null
     *
     * widgetbox_id/site_key 값을 공통 규칙으로 정규화해
     * history 조회/삭제에서 사용할 식별자 쌍으로 축소한다.
     */
    private function resolveHistoryIdentityValues(mixed $widgetBoxId, mixed $siteKey): ?array
    {
        $resolvedWidgetBoxId = $this->normalizeIdentityValue(
            $widgetBoxId,
        );

        if ($resolvedWidgetBoxId === null) {
            return null;
        }

        $resolvedSiteKey = $this->normalizeIdentityValue(
            $siteKey,
        );

        if ($resolvedSiteKey === null) {
            return null;
        }

        return [$resolvedWidgetBoxId, $resolvedSiteKey];
    }

    /**
     * 식별자 후보를 non-empty 문자열로 정규화한다.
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
