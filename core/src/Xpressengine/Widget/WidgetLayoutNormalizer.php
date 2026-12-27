<?php

/**
 * Class WidgetLayoutNormalizer
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget;

use Illuminate\Support\Arr;
use Xpressengine\Widget\Consts\WidgetLayout;

/**
 * Class WidgetLayoutNormalizer
 *
 * WidgetBox 레이아웃 배열 접근과 레거시 payload 정규화를 담당한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetLayoutNormalizer
{
    /**
     * 정적 레이아웃 보정 헬퍼이므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }

    /**
     * row 노드에서 columns 후보 값을 원형 그대로 꺼낸다.
     * 키가 없으면 노드 자체를 fallback으로 반환해 레거시 column 배열 payload를 같은 경로에서 처리한다.
     *
     * @param array<string, mixed> $rowNode
     */
    public static function columnsNode(array $rowNode): mixed
    {
        return Arr::get(
            $rowNode,
            WidgetLayout::COLS,
            $rowNode,
        );
    }

    /**
     * layout 노드가 명시 options 배열을 보유하는지 판단한다.
     *
     * @param array<string, mixed> $layoutNode
     */
    public static function hasOptionsArray(array $layoutNode): bool
    {
        return array_key_exists(WidgetLayout::OPTIONS, $layoutNode)
            && is_array($layoutNode[WidgetLayout::OPTIONS]);
    }

    /**
     * container 노드에서 rows를 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $container
     *
     * @return array<int, mixed>
     */
    public static function resolveRows(array $container): array
    {
        return self::resolveArrayNode($container, WidgetLayout::ROWS);
    }

    /**
     * container 노드에 정규화된 rows를 다시 기록한다.
     *
     * @param array<string, mixed> $container
     * @param array<int, mixed> $rows
     *
     * @return array<string, mixed>
     */
    public static function withRows(array $container, array $rows): array
    {
        $container[WidgetLayout::ROWS] = $rows;

        return $container;
    }

    /**
     * row 노드에서 columns를 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $row
     *
     * @return array<int, mixed>
     */
    public static function resolveColumns(array $row): array
    {
        return self::resolveArrayNode($row, WidgetLayout::COLS);
    }

    /**
     * row 노드에 정규화된 columns를 다시 기록한다.
     *
     * @param array<string, mixed> $row
     * @param array<int, mixed> $columns
     *
     * @return array<string, mixed>
     */
    public static function withColumns(array $row, array $columns): array
    {
        $row[WidgetLayout::COLS] = $columns;

        return $row;
    }

    /**
     * layout 노드에서 options를 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $layoutNode
     *
     * @return array<string, mixed>
     */
    public static function resolveOptions(array $layoutNode): array
    {
        return self::resolveArrayNode($layoutNode, WidgetLayout::OPTIONS);
    }

    /**
     * layout 노드에 정규화된 options를 다시 기록한다.
     *
     * @param array<string, mixed> $layoutNode
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public static function withOptions(array $layoutNode, array $options): array
    {
        $layoutNode[WidgetLayout::OPTIONS] = $options;

        return $layoutNode;
    }

    /**
     * options 배열에 refresh timestamp를 기록한다.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public static function withRefreshTime(array $options): array
    {
        $options[WidgetLayout::REFRESH_TIME] = time();

        return $options;
    }

    /**
     * container 옵션에서 HTML attributes 맵을 꺼낸다.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>|null
     */
    public static function resolveAttributes(array $options): ?array
    {
        $attributes = Arr::get($options, WidgetLayout::ATTRIBUTES);

        return is_array($attributes) ? $attributes : null;
    }

    /**
     * container 옵션을 기준으로 wrapper class를 결정한다.
     *
     * @param array<string, mixed> $options
     */
    public static function resolveContainerClass(array $options): string
    {
        return self::isFluidContainerOption(
            Arr::get($options, WidgetLayout::FLUID),
        )
            ? WidgetLayout::CONTAINER_FLUID_CLASS
            : WidgetLayout::CONTAINER_CLASS;
    }

    /**
     * column 노드에서 grid 설정을 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $columnData
     *
     * @return array<string, mixed>
     */
    public static function resolveGrid(array $columnData): array
    {
        return self::resolveArrayNode($columnData, WidgetLayout::GRID);
    }

    /**
     * column 노드에서 nested rows를 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $columnData
     *
     * @return array<int, mixed>
     */
    public static function resolveNestedRows(array $columnData): array
    {
        return self::resolveArrayNode($columnData, WidgetLayout::ROWS);
    }

    /**
     * column 노드에서 widget 목록을 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $columnData
     *
     * @return array<int, mixed>
     */
    public static function resolveWidgets(array $columnData): array
    {
        return self::resolveArrayNode($columnData, WidgetLayout::WIDGETS);
    }

    /**
     * column 노드에 정규화된 widget 목록을 다시 기록한다.
     *
     * @param array<string, mixed> $columnData
     * @param array<int, mixed> $widgets
     *
     * @return array<string, mixed>
     */
    public static function withWidgets(array $columnData, array $widgets): array
    {
        $columnData[WidgetLayout::WIDGETS] = $widgets;

        return $columnData;
    }

    /**
     * widget payload에 편집기 표시용 widget 이름을 기록한다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * @return array<string, mixed>
     */
    public static function withWidgetName(array $widgetPayload, string $widgetName): array
    {
        Arr::set($widgetPayload, WidgetLayout::WIDGET_NAME, $widgetName);

        return $widgetPayload;
    }

    /**
     * widget payload에 편집기 표시용 skin 이름을 기록한다.
     *
     * @param array<string, mixed> $widgetPayload
     *
     * @return array<string, mixed>
     */
    public static function withSkinName(array $widgetPayload, string $skinName): array
    {
        Arr::set($widgetPayload, WidgetLayout::SKIN_NAME, $skinName);

        return $widgetPayload;
    }

    /**
     * layout 노드가 column payload인지 판단한다.
     *
     * @param array<string, mixed> $layoutNode
     */
    public static function isColumnPayload(array $layoutNode): bool
    {
        return array_key_exists(WidgetLayout::GRID, $layoutNode);
    }

    /**
     * 레거시/중첩 column 후보를 단일 column payload로 평탄화한다.
     *
     * @param array<string|int, mixed> $column
     *
     * @return array<string, mixed>
     */
    public static function normalizeColumnPayload(array $column): array
    {
        if (self::isColumnPayload($column)) {
            return $column;
        }

        $parts = array_filter(
            array_values($column),
            is_array(...),
        );

        if (blank($parts)) {
            return [];
        }

        return array_merge(...$parts);
    }

    /**
     * payload가 숫자 인덱스만 가진 레거시 구조인지 판단한다.
     *
     * @param array<int|string, mixed> $payload
     */
    public static function hasOnlyNumericKeys(array $payload): bool
    {
        foreach ($payload as $key => $value) {
            if (! self::isNumericArrayKey($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * row payload가 레거시 숫자 인덱스 구조인지 판단한다.
     *
     * @param array<int|string, mixed> $row
     */
    public static function isLegacyRowPayload(array $row): bool
    {
        return self::hasOnlyNumericKeys($row)
            && ! array_key_exists(WidgetLayout::COLS, $row);
    }

    /**
     * container payload가 레거시 숫자 인덱스 구조인지 판단한다.
     *
     * @param array<int|string, mixed> $container
     */
    public static function isLegacyContainerPayload(array $container): bool
    {
        return self::hasOnlyNumericKeys($container)
            && ! array_key_exists(WidgetLayout::ROWS, $container);
    }

    /**
     * container payload가 명시 rows 배열을 보유하는지 판단한다.
     *
     * @param array<int|string, mixed> $container
     */
    public static function hasRowsArray(array $container): bool
    {
        return array_key_exists(WidgetLayout::ROWS, $container)
            && is_array($container[WidgetLayout::ROWS]);
    }

    /**
     * 레거시 container payload를 rows/options 구조로 감싼다.
     *
     * @return array{
     *     rows: mixed,
     *     options: array{
     *
     *     }
     * }
     */
    public static function wrapLegacyContainerPayload(mixed $payload): array
    {
        return [
            WidgetLayout::ROWS => $payload,
            WidgetLayout::OPTIONS => [],
        ];
    }

    /**
     * 레거시 row payload를 cols/options 구조로 감싼다.
     *
     * @return array{
     *     cols: mixed,
     *     options: array{
     *
     *     }
     * }
     */
    public static function wrapLegacyRowPayload(mixed $payload): array
    {
        return [
            WidgetLayout::COLS => $payload,
            WidgetLayout::OPTIONS => [],
        ];
    }

    /**
     * container 목록에서 rows만 추출해 row 렌더 경로로 평탄화한다.
     *
     * 유효한 rows를 찾지 못하면 입력 payload를 그대로 반환해
     * row 기반 구조도 같은 흐름에서 처리한다.
     *
     * @param array<int|string, mixed> $content
     *
     * @return array<int|string, mixed>
     */
    public static function extractRowsFromContainerContent(array $content): array
    {
        $rows = [];

        foreach ($content as $container) {
            if (! is_array($container)) {
                continue;
            }

            foreach (self::resolveRows($container) as $row) {
                $rows[] = $row;
            }
        }

        return blank($rows) ? $content : $rows;
    }

    /**
     * array key가 레거시 payload의 숫자 인덱스 표현인지 판정한다.
     */
    private static function isNumericArrayKey(int|string $key): bool
    {
        return is_int($key) || ($key !== '' && ctype_digit($key));
    }

    /**
     * 배열 노드를 기본값과 함께 안전한 배열로 정규화한다.
     *
     * @param array<string, mixed> $source
     *
     * @return array<array-key, mixed>
     */
    private static function resolveArrayNode(array $source, string $key): array
    {
        $node = Arr::get($source, $key, []);

        return is_array($node) ? $node : [];
    }

    /**
     * container fluid 옵션을 bool/int/string 입력에서 boolean 정책값으로 축소한다.
     */
    private static function isFluidContainerOption(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        // boolean 문자열로 해석 가능한 정수/문자열만 허용하고 빈 값은 기본 정책으로 돌린다.
        if ((! is_int($value) && ! is_string($value)) || ($normalizedValue = trim((string) $value)) === '') {
            return false;
        }

        return filter_var(
            $normalizedValue,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        ) ?? false;
    }
}
