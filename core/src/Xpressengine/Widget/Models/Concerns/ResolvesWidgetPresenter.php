<?php

/**
 * Trait ResolvesWidgetPresenter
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

use Illuminate\Support\Arr;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Presenters\HTMLPresenter;
use Xpressengine\Widget\Presenters\XEUIPresenter;

/**
 * Trait ResolvesWidgetPresenter
 *
 * Widget options에서 presenter class-string과 container 지원 여부를 해석한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait ResolvesWidgetPresenter
{
    /**
     * options가 presenter를 제공하지 않을 때 사용하는 기존 XE UI presenter다.
     */
    private const string DEFAULT_PRESENTER = XEUIPresenter::class;

    /**
     * @param array<string, mixed> $widgetOptions
     *
     * options.presenter는 외부 입력/저장값에서 온 class-string이므로 계약 확인 후 기본값으로 fallback한다.
     */
    private function resolvePresenterFromOptions(array $widgetOptions): string
    {
        $presenterClass = Arr::get(
            array: $widgetOptions,
            key: WidgetBoxField::PRESENTER,
        );

        // 옵션에 들어온 presenter 값이 비문자열/공백/계약 불일치면 저장값을 신뢰하지 않고 기본 presenter로 수렴한다.
        if (
            ! is_string($presenterClass)
            || ($presenterClass = trim($presenterClass)) === ''
            || ! is_a($presenterClass, PresenterInterface::class, true)
            // HTMLPresenter wraps completed markup, not the layout arrays supplied by WidgetBox.
            || is_a($presenterClass, HTMLPresenter::class, true)
        ) {
            return self::DEFAULT_PRESENTER;
        }

        return $presenterClass;
    }

    /**
     * presenter class-string의 container 지원 여부를 안전한 상수 조회로 확인한다.
     */
    private function isPresenterSupportingContainer(string $presenterClass): bool
    {
        $constantName = $presenterClass.'::SUPPORT_CONTAINER';

        if (! defined($constantName)) {
            return false;
        }

        $supportsContainer = constant($constantName);

        return is_bool($supportsContainer) ? $supportsContainer : false;
    }

    /**
     * @param array<string, mixed> $widgetOptions
     *
     * options.supportContainer는 presenter 기본 정책을 사용자가 override할 수 있는 저장값으로 해석한다.
     */
    private function resolveSupportContainerFromOptions(array $widgetOptions, bool $default): bool
    {
        $value = Arr::get($widgetOptions, WidgetBoxField::SUPPORT_CONTAINER);

        return match (true) {
            is_bool($value) => $value,
            is_int($value) => $value === 1,
            is_string($value) => $this->resolveBooleanStringOption($value) ?? $default,
            default => $default,
        };
    }

    /**
     * 문자열 bool 옵션을 해석 불가 상태까지 표현할 수 있는 nullable boolean으로 변환한다.
     */
    private function resolveBooleanStringOption(string $value): ?bool
    {
        $normalizedValue = trim($value);

        if ($normalizedValue === '') {
            return null;
        }

        $resolvedBoolean = filter_var(
            $normalizedValue,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        );

        return is_bool($resolvedBoolean) ? $resolvedBoolean : null;
    }
}
