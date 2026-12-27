<?php

/**
 * Class WidgetRenderUIObject
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\UIObjects;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Container\BindingResolutionException;
use InvalidArgumentException;
use Stringable;
use Xpressengine\UIObject\Constructs\AbstractUIObject;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Exceptions\InvalidWidgetClassException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;

/**
 * Class WidgetRenderUIObject
 *
 * 단일 Widget 렌더링을 담당하는 UIObject다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetRenderUIObject extends AbstractUIObject
{
    /**
     * 메타 키와 legacy 입력 키가 widget data로 새지 않게 차단하는 예약 키 목록이다.
     *
     * @var array<int, string>
     */
    private const array RESERVED_INPUT_KEYS = [
        WidgetAttribute::ID,
        WidgetAttribute::TITLE,
        WidgetAttribute::SKIN_ID,
        WidgetAttribute::LOCALE,
        WidgetAttribute::ACTIVATE,
    ];

    /**
     * UIObject registry에서 사용할 component id.
     */
    protected static string $id = 'uiobject/xpressengine@widgetRender';

    /**
     * Widget 렌더링 action과 현재 사용자 조회 경계를 주입받는다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        private readonly RenderWidgetAction $renderWidgetAction,
        private readonly AuthFactory $authFactory,
        array $args = [],
    ) {
        parent::__construct($args);
    }

    /**
     * 전달된 인자로 WidgetRender UIObject 인스턴스를 생성한다.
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

        // 등록된 UIObject id가 Widget 구현체가 아니면 단일 widget 렌더링 계약을 보장할 수 없다.
        if (! $uiObject instanceof self) {
            throw new UnexpectedUIObjectException(
                expectedClass: self::class,
                uiObjectId: self::$id,
            );
        }

        return $uiObject;
    }

    /**
     * top-level widget 메타값을 검증하고 내부 `@attributes` payload로 재조립해 렌더링한다.
     *
     * 외부 입력 계약:
     * - 필수: `id`, `title`, `skin-id`
     * - 선택: `locale`
     * - 나머지 top-level key: widget 설정 data
     *
     * 필수 메타값이 하나라도 비어 있으면 입력 계약 위반 예외를 던진다.
     *
     * @throws BindingResolutionException
     * @throws InvalidArgumentException
     * @throws InvalidWidgetClassException
     * @throws NotFoundWidgetException
     */
    public function render(): string
    {
        $arguments = $this->arguments;

        $requiredAttributes = $this->resolveRequiredWidgetAttributes(
            $arguments,
        );

        $widgetPayload = $this->assembleWidgetPayload(
            attributes: $requiredAttributes,
            locale: $this->resolveOptionalLocale($arguments),
            data: $this->resolveWidgetData($arguments),
        );

        $rendered = $this->renderWidgetAction->render(
            widgetId: $requiredAttributes[WidgetAttribute::ID],
            args: $widgetPayload,
            user: $this->resolveRenderUser(),
        );

        return is_scalar($rendered) || $rendered instanceof Stringable
            ? (string) $rendered
            : '';
    }

    /**
     * 필수 widget 메타값을 공백 없는 문자열로 정규화한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, string>
     *
     * @throws InvalidArgumentException
     */
    private function resolveRequiredWidgetAttributes(array $arguments): array
    {
        $widgetId = $this->normalizeRequiredString(
            $arguments[WidgetAttribute::ID] ?? null,
        );

        $title = $this->normalizeRequiredString(
            $arguments[WidgetAttribute::TITLE] ?? null,
        );

        $skinId = $this->normalizeRequiredString(
            $arguments[WidgetAttribute::SKIN_ID] ?? null,
        );

        if ($widgetId === null || $title === null || $skinId === null) {
            throw new InvalidArgumentException(
                'WidgetRenderUIObject requires non-empty top-level id, title, and skin-id arguments.',
            );
        }

        return [
            WidgetAttribute::ID => $widgetId,
            WidgetAttribute::TITLE => $title,
            WidgetAttribute::SKIN_ID => $skinId,
            WidgetAttribute::ACTIVATE => WidgetAttribute::ACTIVATE,
        ];
    }

    /**
     * top-level locale 입력을 안전한 문자열 목록으로 정규화한다.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<int, string>
     *
     * @noinspection DuplicatedCode
     */
    private function resolveOptionalLocale(array $arguments): array
    {
        $locale = $arguments[WidgetAttribute::LOCALE] ?? null;

        if (! is_array($locale)) {
            return [];
        }

        $normalized = [];

        foreach ($locale as $value) {
            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);

            if ($trimmed === '' || isset($normalized[$trimmed])) {
                continue;
            }

            $normalized[$trimmed] = true;
        }

        return array_keys($normalized);
    }

    /**
     * 예약 메타 키를 제거한 뒤 widget 설정 data만 남긴다.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function resolveWidgetData(array $arguments): array
    {
        foreach (self::RESERVED_INPUT_KEYS as $reservedKey) {
            unset($arguments[$reservedKey]);
        }

        return $arguments;
    }

    /**
     * 내부 widget 렌더링 표준인 `@attributes` payload를 조립한다.
     *
     * @param array<string, string> $attributes
     * @param array<int, string> $locale
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function assembleWidgetPayload(array $attributes, array $locale, array $data): array
    {
        if (filled($locale)) {
            $attributes[WidgetAttribute::LOCALE] = $locale;
        }

        return [
            ...$data,
            WidgetAttribute::ROOT => $attributes,
        ];
    }

    /**
     * 필수 메타 입력을 공백 없는 문자열로 수렴한다.
     */
    private function normalizeRequiredString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }

    /**
     * Widget 렌더링 권한 판정에 사용할 현재 사용자를 반환한다.
     *
     * XE guard가 아닌 다른 guard가 연결된 상황에서는 UserInterface가 아닐 수 있으므로
     * RenderWidgetAction 경계에 넘기기 전에 Guest로 수렴한다.
     */
    private function resolveRenderUser(): UserInterface
    {
        $user = $this->authFactory->guard()->user();

        if ($user instanceof UserInterface) {
            return $user;
        }

        return new Guest;
    }
}
