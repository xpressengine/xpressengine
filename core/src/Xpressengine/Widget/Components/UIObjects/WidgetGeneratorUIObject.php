<?php

/**
 * Class WidgetGeneratorUIObject
 *
 * @category    UIObjects
 * @package     Xpressengine\Widget\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\UIObjects;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Throwable;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\Widget\WidgetHandler;

/**
 * Class WidgetGeneratorUIObject
 *
 * Widget 선택 UIObject의 view payload와 asset 등록을 조립한다.
 *
 * Widget 목록 조회는 WidgetHandler에 위임하고,
 * 실제 widget 생성/직렬화는 frontend script와 handler 경계에 남긴다.
 *
 * @category    UIObjects
 * @package     Xpressengine\Widget\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetGeneratorUIObject extends AbstractUIObject
{
    /**
     * UIObject registry에서 사용하는 기존 component id를 유지한다.
     */
    protected static string $id = 'uiobject/xpressengine@widgetGenerator';

    /**
     * Widget 생성기 UI를 렌더링하는 view 이름이다.
     */
    protected string $view = 'uiobjects.widget.generator';

    /**
     * Widget 조회와 frontend asset 등록 경계를 주입받는다.
     *
     * parent 생성자를 호출해 UIObject 원본 인자 저장 계약은 그대로 유지한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        private readonly WidgetHandler $widgetHandler,
        private readonly FrontendHandler $frontend,
        array $args = [],
    ) {
        parent::__construct($args);
    }

    /**
     * 전달된 인자로 WidgetGenerator UIObject 인스턴스를 생성한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @throws BindingResolutionException
     * @throws UnexpectedUIObjectException
     */
    public static function make(array $arguments): self
    {
        /** @var UIObjectHandler $uiObjectHandler */
        $uiObjectHandler = app(UIObjectHandler::class);

        $uiObject = $uiObjectHandler->create(
            self::$id,
            $arguments,
        );

        // 등록된 UIObject id가 WidgetGenerator 구현체가 아니면 생성기 렌더링 계약을 보장할 수 없다.
        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * Widget 생성기 view가 요구하는 목록, element id, 코드 노출 여부를 조립한다.
     *
     * UIObject 인자는 외부 템플릿에서 자유롭게 넘어올 수 있으므로 배열이 아닐 때는 빈 설정으로 수렴한다.
     *
     * @throws Throwable view 렌더링 또는 frontend asset 등록 중 실패한 경우
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function render(): string
    {
        $arguments = is_array($this->arguments) ? $this->arguments : [];

        $id = $this->resolveWidgetGeneratorId($arguments);
        $widgets = $this->resolveWidgetOptions();
        $showCode = $this->resolveShowCode($arguments);

        $this->loadFiles();

        $viewPayload = [
            'id' => $id,
            'widgets' => $widgets,
            'show_code' => $showCode,
        ];

        $this->template = view($this->view, $viewPayload)->render();

        return (string) parent::render();
    }

    /**
     * Widget 생성기 화면에서 필요한 frontend asset을 등록한다.
     *
     * asset path는 기존 배포 경로를 유지해 view와 javascript 사이의 호환성을 깨지 않게 한다.
     */
    protected function loadFiles(): void
    {
        $this->frontend->js([
            'assets/core/xe-ui-component/js/xe-page.js',
            'assets/core/uiobject/widget/generator.js',
        ])->load();
    }

    /**
     * Widget 코드 노출 옵션을 view 계약에 맞는 boolean 값으로 정규화한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveShowCode(array $arguments): bool
    {
        return (bool) Arr::get(
            $arguments,
            key: 'show_code',
            default: true,
        );
    }

    /**
     * Widget 생성기 wrapper id를 외부 인자 또는 sequence 기반 기본값으로 확정한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveWidgetGeneratorId(array $arguments): string
    {
        $defaultId = 'widget-generator-'.self::seq();

        $configuredId = Arr::get(
            $arguments,
            key: 'id',
            default: $defaultId,
        );

        return (string) $configuredId;
    }

    /**
     * Widget registry를 select option payload로 변환한다.
     *
     * WidgetHandler를 통해 검증된 registry 목록만 읽어 registry 구현 세부사항에 직접 의존하지 않는다.
     *
     * @return array<string, string>
     */
    private function resolveWidgetOptions(): array
    {
        $widgets = [
            '' => '위젯을 선택하세요',
        ];

        foreach ($this->widgetHandler->getAll() as $id => $class) {
            // select option label은 widget class의 component metadata를 기준으로 표시한다.
            $widgets[$id] = $class::getTitle();
        }

        return $widgets;
    }
}
