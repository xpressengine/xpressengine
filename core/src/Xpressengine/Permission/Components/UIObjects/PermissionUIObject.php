<?php

/**
 * Class PermissionUIObject
 *
 * @category    UIObjects
 * @package     Xpressengine\Permission\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Components\UIObjects;

use Illuminate\Contracts\Container\Container;
use JsonException;
use Throwable;
use Xpressengine\Permission\Grant;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\UIObject\Constructs\AbstractUIObject;

/**
 * Class PermissionUIObject
 *
 * 권한 UI를 화면에 그릴 때 필요한 데이터/마크업/자원을 한 번에 준비한다.
 *
 * [책임 범위]
 * - 전달된 arguments를 최소 계약으로 정규화한다.
 * - 권한 데이터(grant)를 JS가 소비할 payload로 조립한다.
 * - 번들 자원과 라우트, 번역키를 등록하고 컨테이너에 출력용 div를 구성한다.
 *
 * @category    UIObjects
 * @package     Xpressengine\Permission\Components\UIObjects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionUIObject extends AbstractUIObject
{
    /**
     * 프론트엔드 자원 경로.
     */
    private const string PERMISSION_ASSET_JS = '/assets/core/permission/permission.bundle.js';

    private const string PERMISSION_ASSET_CSS = '/assets/core/permission/permission.css';

    /**
     * 출력 마크업의 스타일/식별자를 구성하는 클래스명 및 data-* 기본키.
     */
    private const string CONTAINER_CLASS = '__xe__uiobject_permission';

    private const string DATA_KEY_PREFIX = '__xe__permission_';

    private const string UI_OBJECT_DATA_KEY_SUFFIX = '_uiobject_data';

    /**
     * 프론트엔드에서 참조하는 data-* 속성 이름.
     */
    private const string DATA_KEY_PERMISSION = 'data-data';

    private const string DATA_KEY_TITLE = 'data-title';

    private const string DATA_KEY_NAME = 'data-key';

    private const string DATA_KEY_USER_URL = 'data-user-url';

    private const string DATA_KEY_GROUP_URL = 'data-group-url';

    private const string DATA_KEY_TYPE = 'data-type';

    private const string DATA_KEY_VGROUP = 'data-vgroup-all';

    /**
     * 외부에서 전달되는 argument 키.
     */
    private const string ARG_GRANT = 'grant';

    private const string ARG_TITLE = 'title';

    private const string ARG_MODE = 'mode';

    /**
     * payload 표준 키.
     */
    private const string PAYLOAD_MODE = Grant::MODE;

    private const string PAYLOAD_RATING = Grant::RATING_TYPE;

    private const string PAYLOAD_GROUP = Grant::GROUP_TYPE;

    private const string PAYLOAD_USER = Grant::USER_TYPE;

    private const string PAYLOAD_EXCEPT = Grant::EXCEPT_TYPE;

    private const string PAYLOAD_EXCEPT_GROUP = Grant::EXCEPT_GROUP_TYPE;

    private const string PAYLOAD_VGROUP = Grant::VGROUP_TYPE;

    /**
     * 권한 payload 조회에 사용하는 컨테이너 repository binding key.
     */
    private const string REPOSITORY_USERS = 'xe.users';

    private const string REPOSITORY_GROUPS = 'xe.user.groups';

    private const string REPOSITORY_VIRTUAL_GROUPS = 'xe.user.virtualGroups';

    /** 라우트 이름 상수. */
    private const string ROUTE_SETTINGS_USER_SEARCH = 'settings.user.search';

    private const string ROUTE_MANAGE_GROUP_SEARCH = 'manage.group.search';

    /** 사용자 조회 기본 컬럼. */
    private const array USER_COLUMNS = [
        'id',
        'display_name',
    ];

    /**
     * 권한 UI 번역 키.
     */
    private const array TRANSLATION_KEYS = [
        'xe::inheritMode',
        'xe::userRatingAdministrator',
        'xe::userRatingManager',
        'xe::user',
        'xe::guest',
        'xe::userRating',
        'xe::includeUserOrGroup',
        'xe::excludeUserOrGroup',
        'xe::includeVGroup',
        'xe::explainIncludeUserOrGroup',
        'xe::explainExcludeUserOrGroup',
    ];

    protected static string $id = 'uiobject/xpressengine@permission';

    /**
     * FrontendHandler와 컨테이너를 주입받아 UIObject 경계를 분리한다.
     * arguments는 부모 생성자 계약을 그대로 전달한다.
     */
    public function __construct(
        private readonly FrontendHandler $frontendHandler,
        private readonly Container $container,
        mixed $args = [],
    ) {
        parent::__construct(
            $args,
        );
    }

    /**
     * UI 렌더링 파이프라인을 실행한다.
     * - 입력 정규화 → payload 생성 → html 생성 → 자원 등록 순으로 처리한다.
     */
    public function render(): string
    {
        $arguments = $this->resolveArguments($this->arguments);

        $title = $this->resolveTitle($arguments);
        $grant = $this->resolveGrant($arguments);
        $inheritMode = $this->resolveMode($arguments);

        $permissionJsonString = $this->buildPermissionPayloadJson($grant, $inheritMode);

        $this->template = $this->buildPermissionHtml(
            title: $title,
            permissionJsonString: $permissionJsonString,
        );

        $this->loadAssets();

        return parent::render();
    }

    /**
     * 렌더링 진입점에서 들어온 arguments 계약을 정규화한다.
     * 비정상 타입은 빈 배열로 수렴해 NPE 없이 하위 로직을 통과시킨다.
     */
    private function resolveArguments(mixed $arguments): array
    {
        return is_array($arguments) ? $arguments : [];
    }

    /**
     * 제목 값을 문자열로 고정하고 양끝 공백을 제거한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveTitle(array $arguments): string
    {
        $title = $arguments[self::ARG_TITLE] ?? '';

        return is_string($title) ? trim($title) : '';
    }

    /**
     * grant argument가 배열이 아니면 빈 배열로 정규화한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveGrant(array $arguments): array
    {
        $grant = $arguments[self::ARG_GRANT] ?? [];

        return is_array($grant) ? $grant : [];
    }

    /**
     * 권한 모드를 문자열로만 허용해 payload 스키마 훼손을 방지한다.
     *
     * @param array<string, mixed> $arguments
     */
    private function resolveMode(array $arguments): ?string
    {
        $mode = $arguments[self::ARG_MODE] ?? null;

        return is_string($mode) ? $mode : null;
    }

    /**
     * 프론트엔드 번들/스타일/번역을 등록해 클라이언트 초기화 준비 상태를 맞춘다.
     */
    private function loadAssets(): void
    {
        $this->frontendHandler->js(self::PERMISSION_ASSET_JS)->load();
        $this->frontendHandler->css(self::PERMISSION_ASSET_CSS)->load();
        $this->frontendHandler->translation(self::TRANSLATION_KEYS);
    }

    /**
     * grant 데이터를 프런트엔드가 소비할 JSON 문자열로 변환한다.
     * 직렬화 실패시 빈 문자열을 반환해 페이지 렌더 자체는 멈추지 않도록 폴백한다.
     */
    private function buildPermissionPayloadJson(array $grant, ?string $inheritMode): string
    {
        $permissionValueArray = $this->buildPermissionPayloadValues(
            grant: $grant,
            inheritMode: $inheritMode,
        );

        return $this->encodePayloadJson(
            permissionValue: $permissionValueArray,
        );
    }

    /**
     * 권한 payload의 스키마에 맞는 배열을 조립한다.
     *
     * @param array<string, mixed> $grant
     *
     * @return array<string, mixed>
     */
    private function buildPermissionPayloadValues(array $grant, ?string $inheritMode): array
    {
        $payload = [
            self::PAYLOAD_RATING => $grant[self::PAYLOAD_RATING] ?? null,

            self::PAYLOAD_GROUP => $this->resolveGroups(
                $this->extractIdCollection($grant[self::PAYLOAD_GROUP] ?? []),
            ),

            self::PAYLOAD_USER => $this->resolveUsers(
                $this->extractIdCollection($grant[self::PAYLOAD_USER] ?? []),
            ),

            self::PAYLOAD_EXCEPT => $this->resolveUsers(
                $this->extractIdCollection($grant[self::PAYLOAD_EXCEPT] ?? []),
            ),

            self::PAYLOAD_EXCEPT_GROUP => $this->resolveGroups(
                $this->extractIdCollection($grant[self::PAYLOAD_EXCEPT_GROUP] ?? []),
            ),

            self::PAYLOAD_VGROUP => $grant[self::PAYLOAD_VGROUP] ?? [],
        ];

        if ($inheritMode !== null) {
            $payload[self::PAYLOAD_MODE] = $inheritMode;
        }

        return $payload;
    }

    /**
     * JSON 인코딩을 수행하고 예외가 발생하면 빈 문자열로 폴백한다.
     */
    private function encodePayloadJson(array $permissionValue): string
    {
        try {
            return json_encode($permissionValue, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '';
        }
    }

    /**
     * data-* 속성 기반 마크업을 생성한다.
     * JS부트스트랩에 필요한 URL/키/데이터는 모두 단일 루트 div에 인라인으로 전달한다.
     */
    private function buildPermissionHtml(string $title, string $permissionJsonString): string
    {
        $attributes = [
            'class' => self::CONTAINER_CLASS,
            self::DATA_KEY_PERMISSION => $permissionJsonString,
            self::DATA_KEY_TITLE => $title,
            self::DATA_KEY_NAME => self::DATA_KEY_PREFIX.$title.self::UI_OBJECT_DATA_KEY_SUFFIX,
            self::DATA_KEY_USER_URL => $this->resolveRoute(self::ROUTE_SETTINGS_USER_SEARCH),
            self::DATA_KEY_GROUP_URL => $this->resolveRoute(self::ROUTE_MANAGE_GROUP_SEARCH),
            self::DATA_KEY_TYPE => $title,
            self::DATA_KEY_VGROUP => $this->encodeVirtualGroups($this->resolveVirtualGroups()),
        ];

        $parts = [];

        foreach ($attributes as $attributeKey => $attributeValue) {
            $parts[] = $attributeKey.'='."'".$this->stringifyAttributeValue($attributeValue)."'";
        }

        $attributeMarkup = implode(' ', $parts);

        return '<div '.$attributeMarkup.'></div>';
    }

    /**
     * 그룹 id 집합을 실제 그룹 엔티티로 치환한다.
     */
    private function resolveGroups(array $groupIds): array
    {
        return $this->resolveByIdentifier(self::REPOSITORY_GROUPS, $groupIds);
    }

    /**
     * 사용자 id 집합을 실제 사용자 엔티티로 치환한다.
     */
    private function resolveUsers(array $userIds): array
    {
        return $this->resolveByIdentifierWithColumns(self::REPOSITORY_USERS, $userIds);
    }

    /**
     * 가상그룹 repository 결과를 배열 payload로 정규화한다.
     * toArray를 지원하지 않는 항목은 제외한다.
     */
    private function resolveVirtualGroups(): array
    {
        $virtualGroupRepo = $this->invokeRepository(self::REPOSITORY_VIRTUAL_GROUPS);
        $virtualGroups = $this->invokeRepositoryMethod($virtualGroupRepo, 'all');

        if (! is_iterable($virtualGroups)) {
            return [];
        }

        $resolved = [];

        foreach ($virtualGroups as $virtualGroup) {
            if (! is_object($virtualGroup) || ! method_exists($virtualGroup, 'toArray')) {
                continue;
            }

            $resolved[] = $virtualGroup->toArray();
        }

        return $resolved;
    }

    /**
     * repository에서 id 목록 조회를 수행해 순차적인 배열로 반환한다.
     * repository 미존재/조회 실패 시 빈 배열로 안전 폴백한다.
     */
    private function resolveByIdentifier(string $repositoryKey, array $ids): array
    {
        $repo = $this->invokeRepository($repositoryKey);
        $items = $this->invokeRepositoryMethod($repo, 'findMany', $ids);

        if (! is_iterable($items)) {
            return [];
        }

        return is_array($items) ? array_values($items) : iterator_to_array($items);
    }

    /**
     * 기본 컬럼 제한을 두고 id 조회를 수행한다.
     * 조회 실패 시 빈 배열로 수렴해 상위 로직을 단순 유지한다.
     */
    private function resolveByIdentifierWithColumns(string $repositoryKey, array $ids): array
    {
        $repo = $this->invokeRepository($repositoryKey);
        $items = $this->invokeRepositoryMethod($repo, 'findMany', $ids, self::USER_COLUMNS);

        if (! is_iterable($items)) {
            return [];
        }

        return is_array($items) ? array_values($items) : iterator_to_array($items);
    }

    /**
     * 외부로부터 들어온 값에서 int/string id만 추출한다.
     *
     * @return int[]|string[]
     */
    private function extractIdCollection(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(
            $values,
            static fn ($value) => is_int($value) || is_string($value),
        ));
    }

    /**
     * 동적 메서드 호출에서 존재하지 않는 메서드/예외를 통제해 상위 실패 전파를 막는다.
     */
    private function invokeRepositoryMethod(mixed $target, string $method, mixed ...$arguments): mixed
    {
        if (! is_object($target) || ! is_callable([$target, $method])) {
            return null;
        }

        try {
            return $target->{$method}(...$arguments);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * 컨테이너에서 repository를 조회한다.
     * 의존성 조회 실패는 null을 반환해 호출부에서 단일 실패 처리 경로로 모은다.
     */
    private function invokeRepository(string $repositoryKey): mixed
    {
        try {
            return $this->container->get($repositoryKey);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * route() 오류를 흡수해 빈 문자열로 폴백한다.
     * 라우트 바인딩이 없는 환경에서도 화면은 최소 기능으로 렌더링된다.
     */
    private function resolveRoute(string $routeName): string
    {
        try {
            return route($routeName);
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * 가상그룹 payload를 JSON 문자열로 인코딩한다.
     * 실패 시 빈 배열 문자열로 대체해 파싱 에러를 방지한다.
     */
    private function encodeVirtualGroups(array $virtualGroups): string
    {
        try {
            return json_encode($virtualGroups, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '[]';
        }
    }

    /**
     * HTML 데이터 속성에 들어갈 값만 문자열로 제한해 출력한다.
     */
    private function stringifyAttributeValue(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        // HTML attribute context에서 따옴표/대체문자를 안전하게 이스케이프해 data-* 속성 주입을 방지한다.
        return htmlspecialchars(
            string: (string) $value,
            flags: ENT_QUOTES | ENT_SUBSTITUTE,
            encoding: 'UTF-8',
        );
    }
}
