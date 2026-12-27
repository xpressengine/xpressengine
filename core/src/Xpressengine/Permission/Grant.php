<?php

/**
 * Class Grant
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission;

use Illuminate\Support\Arr;
use Illuminate\Support\Fluent;

/**
 * Class Grant
 *
 * 권한 액션 단위로 허용/제외 payload를 관리하는 값 객체.
 *
 * - 라라벨 Fluent 시그니처(`set($key, $value)`)와 호환되도록 `set`을 유지한다.
 * - 내부적으로 legacy 2인자/3인자 `set` 호출을 분리해 해석한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Grant extends Fluent
{
    /**
     * 2인자 `set` 호출인지, 3인자 `set` 호출인지 구분하는 기준값.
     */
    private const int SET_WITH_PAYLOAD_ARGUMENT_COUNT = 3;

    /**
     * UI payload에서 사용되는 모드 키.
     */
    public const string MODE = 'mode';

    /**
     * 권한 타입: 평점.
     */
    public const string RATING_TYPE = 'rating';

    /**
     * 권한 타입: 그룹.
     */
    public const string GROUP_TYPE = 'group';

    /**
     * 권한 타입: 사용자.
     */
    public const string USER_TYPE = 'user';

    /**
     * 권한 타입: 제외 사용자.
     */
    public const string EXCEPT_TYPE = 'except';

    /**
     * 권한 타입: 제외 그룹.
     */
    public const string EXCEPT_GROUP_TYPE = 'exceptGroup';

    /**
     * 권한 타입: 가상 그룹.
     */
    public const string VGROUP_TYPE = 'vgroup';

    /**
     * 액션의 payload를 추가한다.
     *
     * - 액션이 비어 있으면 기존 동작(`set`)처럼 동작한다.
     * - 동일 액션이 이미 존재하면 하위 타입 기준으로 병합한다.
     *
     * @param string|array<int|string, mixed> $type
     */
    public function add(int|string $action, string|array $type, mixed $payload = null): self
    {
        $storedValue = $this->attributes[$action] ?? null;

        if (blank($storedValue)) {
            if (! is_array($payload) && blank($payload)) {
                return $this->setAction($action, $type);
            }

            return $this->setActionOption($action, (string) $type, $payload);
        }

        if (! is_array($payload) && blank($payload)) {
            return $this->addAction($action, Arr::wrap($type));
        }

        return $this->addActionOption($action, (string) $type, $payload);
    }

    /**
     * 액션 payload를 배열 병합 방식으로 추가한다.
     *
     * @param array<int|string, mixed> $typeValues
     */
    public function addAction(int|string $action, array $typeValues): self
    {
        $existing = $this->attributes[$action] ?? [];

        if (! is_array($existing)) {
            $existing = [];
        }

        $this->attributes[$action] = array_merge($existing, $typeValues);
        $this->attributes = array_filter($this->attributes);

        return $this;
    }

    /**
     * 액션 내 특정 권한 타입(payload key)에 값을 누적해 추가한다.
     */
    public function addActionOption(int|string $action, string $type, mixed $payload): self
    {
        $existing = $this->attributes[$action][$type] ?? [];

        if (! is_array($existing)) {
            $existing = Arr::wrap($existing);
        }

        $this->attributes[$action][$type] = array_merge(
            $existing,
            Arr::wrap($payload),
        );

        $this->attributes = array_filter($this->attributes);

        return $this;
    }

    /**
     * Fluent(`set`)과 호환되도록 2인자 호출과 3인자 호출을 분기 처리한다.
     *
     * - 2인자: `set($key, $value)`는 action 전체 payload를 저장한다.
     * - 3인자: `set($key, $value, $payload)`는 key를 action, value를 type으로 해석한다.
     */
    public function set($key, $value, mixed $payload = null): self
    {
        if (func_num_args() < self::SET_WITH_PAYLOAD_ARGUMENT_COUNT) {
            return $this->setAction($key, $value);
        }

        if (! is_string($value)) {
            return $this->setAction($key, [$value => $payload]);
        }

        return $this->setActionOption($key, $value, $payload);
    }

    /**
     * 액션의 최상위 payload를 교체한다.
     *
     * @return $this
     */
    public function setAction(int|string $action, mixed $payload): self
    {
        $this->attributes[$action] = $payload;
        $this->attributes = array_filter($this->attributes);

        return $this;
    }

    /**
     * 액션 내 특정 타입의 payload를 배열 값으로 저장한다.
     *
     * @return $this
     */
    public function setActionOption(int|string $action, string $type, mixed $payload): self
    {
        $this->attributes[$action][$type] = Arr::wrap($payload);
        $this->attributes = array_filter($this->attributes);

        return $this;
    }

    /**
     * Fluent의 제외 키 목록 호출과 XE 레거시 제외 payload 등록 호출을 구분한다.
     *
     * - 1인자: `except($keys)`는 Fluent처럼 제외할 키 목록으로 해석한다.
     * - 2인자: `except($keys, $type)`는 keys를 permission action으로 해석한다.
     *
     * @return array<int|string, mixed>|self
     */
    public function except($keys, mixed $type = null): array|self
    {
        if (func_num_args() > 1) {
            return $this->add($keys, self::EXCEPT_TYPE, $type);
        }

        return parent::except($keys);
    }
}
