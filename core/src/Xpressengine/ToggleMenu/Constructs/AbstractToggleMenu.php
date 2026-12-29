<?php

/**
 * Class AbstractToggleMenu
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Constructs;

use Illuminate\Contracts\Support\Arrayable;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;
use Xpressengine\ToggleMenu\Enums\ToggleMenuActionType;

/**
 * Class AbstractToggleMenu
 *
 * 토글 메뉴 아이템 구현체가 공유하는 기본 계약을 제공한다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @implements Arrayable<string, string|null>
 */
abstract class AbstractToggleMenu implements Arrayable, ComponentInterface
{
    use ComponentTrait;

    /**
     * 레거시 뷰/플러그인의 `MENUTYPE_EXEC` 참조를 유지하는 하위 호환 alias다.
     *
     * @deprecated Prefer ToggleMenuActionType::Exec->value.
     * @noinspection PhpUnused
     */
    public const string MENUTYPE_EXEC = ToggleMenuActionType::Exec->value;

    /**
     * 레거시 뷰/플러그인의 `MENUTYPE_LINK` 참조를 유지하는 하위 호환 alias다.
     *
     * @deprecated Prefer ToggleMenuActionType::Link->value.
     * @noinspection PhpUnused
     */
    public const string MENUTYPE_LINK = ToggleMenuActionType::Link->value;

    /**
     * 레거시 뷰/플러그인의 `MENUTYPE_RAW` 참조를 유지하는 하위 호환 alias다.
     *
     * @deprecated Prefer ToggleMenuActionType::Raw->value.
     * @noinspection PhpUnused
     */
    public const string MENUTYPE_RAW = ToggleMenuActionType::Raw->value;

    /**
     * 현재 토글 메뉴가 연결된 대상 component type을 보관한다.
     */
    protected ?string $targetType = null;

    /**
     * 레거시 플러그인이 참조하던 대상 component type 속성명이다.
     *
     * @deprecated Use $targetType in new ToggleMenu implementations.
     */
    protected ?string $componentType = null;

    /**
     * 대상 component의 인스턴스 식별자를 보관한다.
     *
     * 전역 범위 메뉴처럼 인스턴스가 없는 경우 `null`일 수 있다.
     */
    protected ?string $instanceId = null;

    /**
     * 현재 메뉴가 조작할 대상 엔터티 식별자를 보관한다.
     *
     * 문서/댓글처럼 정수 ID를 쓰는 경우와 문자열 키를 쓰는 경우를 모두 허용한다.
     */
    protected string|int|null $identifier = null;

    /**
     * 컴포넌트 메타 정보에서 토글 메뉴 표시명을 반환한다.
     *
     * 레거시 하위 클래스 시그니처와의 호환을 위해 native return type은 강제하지 않고,
     * 실제 반환값은 내부 정규화를 거쳐 문자열 계약으로 맞춘다.
     *
     * @return string
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public static function getTitle()
    {
        return self::resolveComponentInfoString(
            key: 'name',
        );
    }

    /**
     * 컴포넌트 메타 정보에서 토글 메뉴 설명을 반환한다.
     *
     * 레거시 하위 클래스 시그니처와의 호환을 위해 native return type은 강제하지 않는다.
     */
    public static function getDescription(): string
    {
        return self::resolveComponentInfoString(
            key: 'description',
        );
    }

    /**
     * 컴포넌트 메타 정보에서 미리보기 이미지 경로를 반환한다.
     *
     * 메타데이터 원본은 외부 입력이므로 값이 비어 있거나 부적절한 경우 `null`로 정규화한다.
     *
     * @return string|null
     */
    public static function getScreenshot(): ?string
    {
        return self::resolveComponentInfoNullableString(
            key: 'screenshot',
        );
    }

    /**
     * 아이템 실행에 필요한 런타임 문맥을 주입한다.
     *
     * @noinspection PhpDeprecationInspection
     */
    public function setArguments(string $targetType, ?string $instanceId, string|int|null $identifier): void
    {
        $this->targetType = $targetType;
        $this->componentType = $targetType;
        $this->instanceId = $instanceId;
        $this->identifier = $identifier;
    }

    /**
     * 구현체가 별도 초기화가 필요할 때 재정의하는 선택적 부트 진입점이다.
     */
    public static function boot(): void
    {
    }

    /**
     * 메뉴 항목에 표시할 사용자 노출 문자열을 반환한다.
     *
     * 확장 플러그인의 하위 호환성을 위해 native return type은 강제하지 않는다.
     * 직렬화 시점에는 `toArray()`가 문자열 계약으로 정규화한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    abstract public function getText();

    /**
     * 메뉴 렌더링과 실행 방식을 결정하는 타입을 반환한다.
     *
     * `ToggleMenuActionType` enum value 중 하나를 문자열로 반환해야 한다.
     * 레거시 구현체 호환 때문에 native return type은 강제하지 않는다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    abstract public function getType();

    /**
     * 선택된 타입에 맞는 실행 payload를 반환한다.
     *
     * - `exec`: 실행할 JavaScript 표현식
     * - `link`: 이동할 URL
     * - `raw`: 그대로 렌더링할 HTML 조각
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    abstract public function getAction();

    /**
     * 실행 전 선행 로드가 필요한 스크립트 경로를 반환한다.
     *
     * 별도 스크립트가 필요 없으면 `null`을 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    abstract public function getScript();

    /**
     * 메뉴와 함께 표시할 아이콘 식별자를 반환한다.
     *
     * 현재 기본 구현은 아이콘이 없음을 의미하는 `null`을 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function getIcon()
    {
        return null;
    }

    /**
     * 현재 런타임 문맥에서 메뉴를 노출할지 결정한다.
     *
     * 기본 구현은 항상 노출하며, 구현체는 권한이나 대상 상태에 따라 재정의할 수 있다.
     * 레거시 구현체가 `0`, `1`, `null` 같은 값을 반환해도 호출부에서 bool로 해석한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function allows()
    {
        return true;
    }

    /**
     * 프론트엔드 토글 메뉴 응답에 사용할 표준 payload로 직렬화한다.
     *
     * 하위 구현체가 느슨한 타입을 반환하더라도 이 경계에서 문자열/nullable 문자열 계약으로 고정한다.
     *
     * @return array{
     *     text: string,
     *     type: string,
     *     action: string,
     *     script: string|null,
     *     icon: string|null
     * }
     */
    final public function toArray(): array
    {
        return [
            'text' => self::normalizeStringValue($this->getText()),
            'type' => self::normalizeStringValue($this->getType()),
            'action' => self::normalizeStringValue($this->getAction()),
            'script' => self::normalizeNullableStringValue($this->getScript()),
            'icon' => self::normalizeNullableStringValue($this->getIcon()),
        ];
    }

    /**
     * 컴포넌트 메타 정보 값을 문자열 계약으로 정규화한다.
     *
     * 플러그인 메타 정보는 외부 입력 성격이 있으므로, 문자열이 아니더라도 사용자 노출 가능한 scalar만 문자열로 흡수한다.
     */
    private static function resolveComponentInfoString(string $key): string
    {
        $value = static::getComponentInfo($key);

        return self::normalizeStringValue($value);
    }

    /**
     * 컴포넌트 메타 정보 값을 nullable 문자열 계약으로 정규화한다.
     *
     * 미리보기 이미지처럼 선택 입력인 메타 정보는 값이 없을 때 빈 문자열 대신 `null`을 유지해 호출부의 분기 의미를 보존한다.
     */
    private static function resolveComponentInfoNullableString(string $key): ?string
    {
        $value = static::getComponentInfo($key);

        return self::normalizeNullableStringValue($value);
    }

    /**
     * 레거시 구현체가 scalar 또는 비문자열 값을 반환해도 코어 직렬화 계약은 문자열로 유지한다.
     */
    private static function normalizeStringValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return (string) $value;
        }

        return '';
    }

    /**
     * 선택 값은 비어 있으면 null로, scalar면 문자열로 정규화한다.
     */
    private static function normalizeNullableStringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return (string) $value;
        }

        return null;
    }
}
