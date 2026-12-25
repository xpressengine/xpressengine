<?php

/**
 * Class WidgetBoxUIObject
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

use App\Facades\XeSite;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Arr;
use Throwable;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Presenters\HTMLPresenter;
use Xpressengine\Widget\WidgetBoxHandler;
use Xpressengine\Widget\WidgetParser;

/**
 * Class WidgetBoxUIObject
 *
 * WidgetBox UIObject의 presenter 선택과 widget XML 파싱 경계를 조립한다.
 *
 * WidgetBox 조회는 WidgetBoxHandler에 위임하고,
 * 렌더링된 HTML 내부의 widget XML 치환은 WidgetParser 경계에 남긴다.
 *
 * @category    UIObjects
 * @package     Xpressengine\Widget\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxUIObject extends AbstractUIObject
{
    /**
     * UIObject registry에서 사용하는 기존 component id를 유지한다.
     */
    protected static string $id = 'uiobject/xpressengine@widgetbox';

    /**
     * WidgetBox 출력 UI를 렌더링하는 view 이름이다.
     */
    protected string $view = 'uiobjects.widgetbox.show';

    /**
     * WidgetBox 조회와 XML 파싱 경계를 주입받는다.
     *
     * parent 생성자를 호출해 UIObject 원본 인자 저장 계약은 그대로 유지한다.
     */
    public function __construct(
        private readonly WidgetBoxHandler $widgetBoxHandler,
        private readonly WidgetParser $widgetParser,
        private readonly AuthFactory $authFactory,
        array $args = [],
    ) {
        parent::__construct($args);
    }

    /**
     * 전달된 인자로 WidgetBox UIObject 인스턴스를 생성한다.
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

        // 등록된 UIObject id가 WidgetBox 구현체가 아닌 클래스로 해석되면 렌더링 계약을 지킬 수 없다.
        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * WidgetBox presenter를 선택해 view를 렌더링하고 내부 widget XML을 치환한다.
     *
     * UIObject 인자는 외부 템플릿에서 자유롭게 넘어올 수 있으므로 배열이 아닐 때는 빈 설정으로 수렴한다.
     *
     * @throws Throwable view 렌더링 또는 widget XML 파싱 중 실패한 경우
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    public function render(): string
    {
        $arguments = is_array($this->arguments) ? $this->arguments : [];

        $id = $this->resolveWidgetBoxId($arguments);
        $widgetBox = $this->resolveWidgetBox($arguments, $id);
        $presenter = $this->makePresenter($widgetBox);

        $link = Arr::get($arguments, key: 'link');

        $viewPayload = [
            'widgetbox' => $widgetBox,
            'id' => $id,
            'presenter' => $presenter,
            'link' => $link,
        ];

        $this->template = view($this->view, $viewPayload)->render();

        // WidgetBox view가 남긴 widget XML은 최종 출력 전에 현재 렌더 사용자 기준으로 다시 치환한다.
        $this->template = $this->widgetParser->parseXml(
            $this->template,
            $this->resolveRenderUser(),
        );

        return (string) parent::render();
    }

    /**
     * Widget 렌더링 권한 판정에 사용할 현재 사용자를 반환한다.
     *
     * XE guard는 비로그인 상태에서도 Guest를 반환하지만, 다른 guard가 연결된 상황에서는
     * UserInterface가 아닐 수 있으므로 parser 경계에 넘기기 전에 Guest로 수렴한다.
     */
    private function resolveRenderUser(): UserInterface
    {
        $user = $this->authFactory->guard()->user();

        if ($user instanceof UserInterface) {
            return $user;
        }

        return new Guest();
    }

    /**
     * WidgetBox id 인자를 조회 가능한 문자열로 정규화한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveWidgetBoxId(array $arguments): ?string
    {
        $id = Arr::get($arguments, 'id');

        return is_scalar($id) ? trim((string) $id) : null;
    }

    /**
     * 전달된 WidgetBox 인스턴스를 우선 사용하고, 없으면 id 기반 조회로 보완한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveWidgetBox(array $arguments, ?string $id): ?WidgetBox
    {
        $widgetBox = Arr::get($arguments, key: 'widgetbox');

        if ($widgetBox instanceof WidgetBox) {
            $site = trim((string) XeSite::getCurrentSiteKey());

            return $site !== '' && $widgetBox->getSiteKey() === $site ? $widgetBox : null;
        }

        if (filled($id)) {
            return $this->widgetBoxHandler->find($id);
        }

        return null;
    }

    /**
     * WidgetBox가 지정한 presenter를 생성하고, 없으면 빈 HTML presenter로 수렴한다.
     */
    private function makePresenter(?WidgetBox $widgetBox): PresenterInterface
    {
        if (! $widgetBox instanceof WidgetBox) {
            return new HTMLPresenter('');
        }

        $presenterClass = $widgetBox->getPresenter();

        return new $presenterClass(
            $widgetBox->getContent(),
            $widgetBox->getOptions(),
        );
    }
}
