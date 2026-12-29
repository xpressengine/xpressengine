<?php

/**
 * Class BootstrapPresenter
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Presenters;

use Spatie\Html\Elements\Element as HtmlElement;
use Xpressengine\Widget\Presenters\Concerns\AbstractWidgetLayoutPresenter;
use Xpressengine\Widget\WidgetLayoutNormalizer;

/**
 * Class BootstrapPresenter
 *
 * Bootstrap grid 규칙으로 WidgetBox row/column HTML을 렌더링한다.
 *
 * row와 column wrapper class를 Bootstrap 형식으로 결정한다.
 * 공통 widget 순회와 속성 반영은 AbstractWidgetLayoutPresenter 흐름을 재사용한다.
 * 저장된 layout grid 값을 실제 CSS class 문자열로 번역하는 역할만 가진다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class BootstrapPresenter extends AbstractWidgetLayoutPresenter
{
    public const string NAME = 'Bootstrap';

    public const int COLS = 12;

    /**
     * row 내용을 Bootstrap row class가 적용된 wrapper로 감싼다.
     *
     * row 옵션 attribute가 있으면 기본 `row` class 앞단에서 함께 반영해 caller가 wrapper 속성을 덧입힐 수 있게 한다.
     */
    protected function createRowElement(string $content, array $options): HtmlElement
    {
        $rowElement = $this->htmlElement('div');

        $attributes = WidgetLayoutNormalizer::resolveAttributes($options);

        if ($attributes !== null) {
            $rowElement = $this->setElementAttributes(
                $rowElement,
                $attributes,
            );
        }

        return $rowElement->addClass($this->getRowClass())
            ->addChild($content);
    }

    /**
     * column 내용을 grid 설정에 맞는 Bootstrap column wrapper로 감싼다.
     *
     * grid 크기별 class 조합만 담당하고, 실제 child content 생성은 공통 presenter 흐름에 맡긴다.
     */
    protected function createColumnElement(string $content, array $grid = [], array $options = []): HtmlElement
    {
        $columnElement = $this->htmlElement('div');

        $attributes = WidgetLayoutNormalizer::resolveAttributes($options);

        if ($attributes !== null) {
            $columnElement = $this->setElementAttributes(
                $columnElement,
                $attributes,
            );
        }

        $resolvedColumnGridClasses = $this->resolveColumnGridClasses($grid);

        return $columnElement->addClass(implode(' ', $resolvedColumnGridClasses))
            ->addChild($content);
    }

    /**
     * Bootstrap row wrapper에 붙일 기본 class를 반환한다.
     */
    protected function getRowClass(): string
    {
        return 'row';
    }

    /**
     * Bootstrap grid 타입과 칸 수를 column class 한 조각으로 변환한다.
     */
    protected function getColumnClass(string $type, int $count): string
    {
        return sprintf('col-%s-%s', $type, $count);
    }

    /**
     * 저장된 breakpoint => column count 맵에서 유효한 값만 Bootstrap class 조각으로 변환한다.
     *
     * @param array<string, mixed> $grid
     *
     * @return array<int, string>
     */
    private function resolveColumnGridClasses(array $grid): array
    {
        $gridClasses = [];

        foreach ($grid as $breakpoint => $rawGridValue) {
            if ($breakpoint === '') {
                continue;
            }

            $normalizedGridCount = $this->normalizeGridCount(
                $rawGridValue,
            );

            if ($normalizedGridCount === null) {
                continue;
            }

            $gridClasses[] = $this->getColumnClass(
                $breakpoint,
                $normalizedGridCount,
            );
        }

        return $gridClasses;
    }

    /**
     * grid column count 후보를 Bootstrap grid 범위 안의 정수로 제한한다.
     */
    private function normalizeGridCount(mixed $count): ?int
    {
        // 저장 payload의 grid 값은 정수 또는 숫자 문자열로 들어올 수 있어 정수 기준으로 맞춘다.
        $normalizedCount = match (true) {
            is_int($count) => $count,
            is_numeric($count) => (int) $count,
            default => null,
        };

        return ($normalizedCount !== null && $normalizedCount > 0 && $normalizedCount <= self::COLS)
            ? $normalizedCount
            : null;
    }
}
