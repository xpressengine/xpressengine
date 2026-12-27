<?php

/**
 * Class ContainerPresenter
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
use Xpressengine\Widget\Events\Presenter\ContainerContentElementCreated;
use Xpressengine\Widget\WidgetLayoutNormalizer;

/**
 * Class ContainerPresenter
 *
 * XE UI grid 출력에 container wrapper를 추가하는 WidgetBox presenter다.
 *
 * container 단위 layout을 순회해 XE UI row/column HTML을 생성한다.
 * fluid 옵션 또는 attributes 옵션에 따라 container wrapper 속성을 결정한다.
 * row/column grid class 계산은 XEUIPresenter/BootstrapPresenter 계층에 위임한다.
 *
 * 일반 presenter가 row 목록을 바로 루트로 해석하는 것과 달리, 이 구현은 container를 최상위 반복 단위로 사용한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ContainerPresenter extends XEUIPresenter
{
    public const string NAME = 'Container UI';

    public const bool SUPPORT_CONTAINER = true;

    /**
     * container presenter의 실제 루트 렌더링 단계다.
     *
     * data를 row 목록이 아니라 container 목록으로 해석한 뒤 각 container wrapper를 순차적으로 조립한다.
     */
    protected function renderRoot(): string
    {
        return $this->renderContainerWrapper(
            $this->renderContainers($this->data),
        );
    }

    /**
     * container payload가 아닌 값은 무시하고, 유효한 container만 현재 presenter 계약으로 렌더링한다.
     *
     * @param array<int|string, mixed> $containers
     */
    protected function renderContainers(array $containers): string
    {
        $fragments = [];

        foreach ($containers as $container) {
            if (! is_array($container)) {
                continue;
            }

            $fragments[] = $this->renderContainer($container);
        }

        return implode('', $fragments);
    }

    /**
     * 단일 container 데이터에 row HTML과 container wrapper를 적용한다.
     * container wrapper 생성 직후 이벤트를 발행해, listener가 row/column보다 한 단계 바깥 element를 관찰할 수 있게 한다.
     *
     * @param array<string, mixed> $containerData
     */
    protected function renderContainer(array $containerData): string
    {
        $rows = WidgetLayoutNormalizer::resolveRows($containerData);
        $options = WidgetLayoutNormalizer::resolveOptions($containerData);

        $content = $this->renderRows($rows);
        $container = $this->createContainerElement($content, $options);

        $this->dispatchPresenterEvent(
            new ContainerContentElementCreated(self::class, $container, $options),
        );

        return $container->render()->toHtml();
    }

    /**
     * attributes가 명시된 경우 caller 의도를 그대로 우선하고, 그렇지 않을 때만 fluid 여부로 기본 container class를 결정한다.
     *
     * @param array<string, mixed> $options
     */
    protected function createContainerElement(string $content, array $options): HtmlElement
    {
        $container = $this->htmlElement('div');
        $attributes = WidgetLayoutNormalizer::resolveAttributes($options);

        // 별도 attributes가 없으면 fluid 옵션에 맞는 기본 container class를 적용한다.
        if ($attributes === null) {
            $containerClass = WidgetLayoutNormalizer::resolveContainerClass($options);

            return $container->addClass($containerClass)
                ->addChild($content);
        }

        // attributes가 명시된 경우 caller가 전달한 wrapper 속성을 우선한다.
        return $this->setElementAttributes($container, $attributes)
            ->addChild($content);
    }
}
