<?php

/**
 * Trait EnrichesWidgetBoxEditorData
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Models\Concerns;

use App\Facades\XeWidget;
use RuntimeException;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Skin\Facades\Skin;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\WidgetLayoutNormalizer;

/**
 * Trait EnrichesWidgetBoxEditorData
 *
 * WidgetBox 계열 모델의 content 배열을 편집 UI 응답 데이터로 변환한다.
 *
 * 저장 포맷은 유지하고, 편집기 표시용 메타데이터만 덧붙인다.
 * widget/skin 제목 해석과 row/container refresh timestamp 보강을 담당한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait EnrichesWidgetBoxEditorData
{
    /**
     * 편집기 응답용 content를 구성한다.
     *
     * container 지원 여부에 따라 순회 경로만 달라지고
     * 반환 구조 계약은 현재 presenter 정책을 그대로 따른다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    public function getEditorData(): array
    {
        $widgetTitles = $this->resolveWidgetTitleMap();
        $content = $this->getContent();

        // 현재 presenter의 container 지원 여부에 맞춰 편집기 표시용 widget/skin metadata를 보강한다.
        $this->enrichEditorContentByPresenterMode(
            $content,
            $widgetTitles,
        );

        return $content;
    }

    /**
     * @param array<int|string, mixed> $content
     * @param array<string, string> $widgetTitles
     *
     * container presenter와 row presenter의 순회 경로 차이를 한 곳에서 조율한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichEditorContentByPresenterMode(array &$content, array $widgetTitles): void
    {
        if (! $this->isSupportContainer()) {
            $this->enrichWidgetRowsForEditor($content, $widgetTitles);

            return;
        }

        foreach ($content as &$container) {
            $this->enrichContainerEditorData($container, $widgetTitles);
        }

        unset($container);
    }

    /**
     * @return array<string, string>
     *
     * 등록된 widget class가 title 정적 메서드를 제공할 때만
     * 편집기 표시 맵에 포함한다.
     *
     * @throws RuntimeException
     */
    private function resolveWidgetTitleMap(): array
    {
        $widgetTitles = [];
        $widgetList = XeWidget::getAll();

        foreach ($widgetList as $widgetId => $widgetClass) {
            $normalizedWidgetId = $this->normalizeIdentifier($widgetId);

            // 편집기 label 생성을 위해 정규화된 id와 title 제공 class-string만 표시 후보로 인정한다.
            if (
                $normalizedWidgetId === null
                || ! is_callable([$widgetClass, 'getTitle'])
            ) {
                continue;
            }

            $widgetTitles[$normalizedWidgetId] = (string) $widgetClass::getTitle();
        }

        return $widgetTitles;
    }

    /**
     * @param array<string, mixed>|mixed $container
     * @param array<string, string> $widgetTitles
     *
     * container wrapper 메타데이터와 내부 row 메타데이터를 함께 보강한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichContainerEditorData(mixed &$container, array $widgetTitles): void
    {
        if (! is_array($container)) {
            return;
        }

        $this->appendRefreshTime(
            $container,
        );

        if (! WidgetLayoutNormalizer::hasRowsArray($container)) {
            return;
        }

        $rows = WidgetLayoutNormalizer::resolveRows($container);
        $this->enrichWidgetRowsForEditor($rows, $widgetTitles);

        $container = WidgetLayoutNormalizer::withRows($container, $rows);
    }

    /**
     * @param array<int, mixed> $rows
     * @param array<string, string> $widgetTitles
     *
     * row/column/widget 계층을 순회하며 편집기 표시 필드를 주입한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichWidgetRowsForEditor(array &$rows, array $widgetTitles): void
    {
        foreach ($rows as &$row) {
            if (! is_array($row)) {
                continue;
            }

            $this->enrichWidgetRowForEditor($row, $widgetTitles);
        }

        unset($row);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, string> $widgetTitles
     *
     * 단일 row에서 refresh timestamp와 column/widget 보강을 수행한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichWidgetRowForEditor(array &$row, array $widgetTitles): void
    {
        $this->appendRefreshTime($row);

        $columns = WidgetLayoutNormalizer::resolveColumns($row);

        foreach ($columns as &$column) {
            if (! is_array($column)) {
                continue;
            }

            $this->enrichWidgetColumnForEditor($column, $widgetTitles);
        }

        unset($column);

        $row = WidgetLayoutNormalizer::withColumns($row, $columns);
    }

    /**
     * @param array<string, mixed> $column
     * @param array<string, string> $widgetTitles
     *
     * 단일 column의 widget payload 목록을 편집기 메타데이터로 보강한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichWidgetColumnForEditor(array &$column, array $widgetTitles): void
    {
        $widgets = WidgetLayoutNormalizer::resolveWidgets($column);

        $this->enrichWidgetPayloadsForEditor(
            $widgets,
            $widgetTitles,
        );

        $column = WidgetLayoutNormalizer::withWidgets($column, $widgets);
    }

    /**
     * @param array<string, mixed> $layoutNode
     *
     * 기존 options payload가 있는 노드에만 refresh timestamp를 추가한다.
     */
    private function appendRefreshTime(array &$layoutNode): void
    {
        if (! WidgetLayoutNormalizer::hasOptionsArray($layoutNode)) {
            return;
        }

        $options = WidgetLayoutNormalizer::withRefreshTime(
            WidgetLayoutNormalizer::resolveOptions($layoutNode),
        );

        $layoutNode = WidgetLayoutNormalizer::withOptions($layoutNode, $options);
    }

    /**
     * @param array<int, mixed> $widgets
     * @param array<string, string> $widgetTitles
     *
     * widget payload에 표시 이름(widget/skin)과 기본 활성값을 보강한다.
     *
     * @throws SkinNotFoundException
     * @throws RuntimeException
     */
    private function enrichWidgetPayloadsForEditor(array &$widgets, array $widgetTitles): void
    {
        foreach ($widgets as &$widgetInfo) {
            if (! is_array($widgetInfo)) {
                continue;
            }

            $widgetId = $this->normalizeIdentifier(WidgetAttribute::getId($widgetInfo));
            $skinId = $this->normalizeIdentifier(WidgetAttribute::getSkinId($widgetInfo));

            // 편집기 표시용 widget 이름은 registry title map에서만 보강하고, 없으면 빈 label로 유지한다.
            $widgetInfo = WidgetLayoutNormalizer::withWidgetName(
                $widgetInfo,
                $widgetId !== null ? ($widgetTitles[$widgetId] ?? '') : '',
            );

            $widgetInfo = WidgetLayoutNormalizer::withSkinName(
                $widgetInfo,
                $this->resolveSkinTitle($skinId),
            );

            // activate 값이 비어 있으면 편집기 토글 UI 기준을 노출 상태로 맞춘다.
            $widgetInfo = WidgetAttribute::ensureActivateValue($widgetInfo);
        }

        unset($widgetInfo);
    }

    /**
     * skin id를 편집기 표시용 title 문자열로 변환한다.
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function resolveSkinTitle(mixed $skinId): string
    {
        $normalizedSkinId = $this->normalizeIdentifier($skinId);

        if ($normalizedSkinId === null) {
            return '';
        }

        if (! Skin::has($normalizedSkinId)) {
            return '';
        }

        $skin = Skin::get($normalizedSkinId);

        return (string) $skin->getTitle();
    }

    /**
     * widget/skin id 후보를 편집기 표시 맵 조회에 사용할 non-empty 문자열로 정규화한다.
     */
    private function normalizeIdentifier(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }
}
