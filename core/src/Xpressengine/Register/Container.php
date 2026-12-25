<?php

/**
 * Class Container
 *
 * @category    Register
 * @package     Xpressengine\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Register;

use Illuminate\Support\Arr;
use Stringable;
use Xpressengine\Register\Contracts\ContainerInterface;
use Xpressengine\Register\Exceptions\ValueMustBeArrayException;

/**
 * Class Container
 *
 * 점 표기 키를 지원하는 전역 레지스트리 저장소다.
 *
 * @category    Register
 * @package     Xpressengine\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Container implements ContainerInterface
{
    /**
     * 등록된 항목 저장소다.
     *
     * @var array<string, mixed>
     */
    private array $items = [];

    /**
     * 주어진 키가 레지스트리에 존재하는지 확인한다.
     */
    public function has(string $key): bool
    {
        return Arr::has($this->items, $key);
    }

    /**
     * 레지스트리에서 키에 대응하는 값을 조회한다.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->items, $key, $default);
    }

    /**
     * 단일 키 또는 키-값 집합을 레지스트리에 덮어쓴다.
     */
    public function set(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            $this->setMany($key);

            return;
        }

        Arr::set($this->items, $key, $value);
    }

    /**
     * 값이 아직 없을 때만 항목을 등록한다.
     */
    public function add(string $key, mixed $value): void
    {
        $this->items = Arr::add($this->items, $key, $value);
    }

    /**
     * 배열 값의 앞쪽에 새 항목을 추가한다.
     *
     * @throws ValueMustBeArrayException
     */
    public function prepend(string $key, mixed $value): void
    {
        $items = $this->requireArrayValue($key);
        array_unshift($items, $value);

        $this->set($key, $items);
    }

    /**
     * 배열 값의 뒤쪽에 새 항목을 추가하거나 식별자 키로 치환한다.
     *
     * @throws ValueMustBeArrayException
     */
    public function push(string $key, mixed $id, mixed $value = null): void
    {
        $items = $this->requireArrayValue($key);

        if ($value === null) {
            $items[] = $id;
        } else {
            $items[$id] = $value;
        }

        $this->set($key, $items);
    }

    /**
     * 현재 등록된 전체 항목을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * ArrayAccess의 존재 여부 조회를 레지스트리 조회로 위임한다.
     */
    public function offsetExists(mixed $offset): bool
    {
        $key = $this->normalizeOffsetKey($offset);

        return $key !== null && $this->has($key);
    }

    /**
     * ArrayAccess의 값 조회를 레지스트리 조회로 위임한다.
     */
    public function offsetGet(mixed $offset): mixed
    {
        $key = $this->normalizeOffsetKey($offset);

        return $key === null ? null : $this->get($key);
    }

    /**
     * ArrayAccess 쓰기를 레지스트리 설정으로 위임한다.
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $key = $this->normalizeOffsetKey($offset);

        if ($key === null) {
            return;
        }

        $this->set($key, $value);
    }

    /**
     * ArrayAccess 삭제 요청은 null 할당으로 정규화한다.
     */
    public function offsetUnset(mixed $offset): void
    {
        $key = $this->normalizeOffsetKey($offset);

        if ($key === null) {
            return;
        }

        $this->set($key);
    }

    /**
     * 일괄 입력을 동일한 저장 규칙으로 순차 반영한다.
     *
     * @param array<string, mixed> $items
     */
    private function setMany(array $items): void
    {
        foreach ($items as $key => $value) {
            Arr::set($this->items, $key, $value);
        }
    }

    /**
     * 배열 전용 조작 전에 현재 값을 검증하고 표준화한다.
     *
     * @return array<int|string, mixed>
     *
     * @throws ValueMustBeArrayException
     */
    private function requireArrayValue(string $key): array
    {
        $value = $this->get($key, []);

        if (! is_array($value)) {
            throw new ValueMustBeArrayException();
        }

        return $value;
    }

    /**
     * ArrayAccess 입력 오프셋을 레지스트리 키 문자열로 정규화한다.
     */
    private function normalizeOffsetKey(mixed $offset): ?string
    {
        if (is_string($offset)) {
            return $offset;
        }

        if (
            is_int($offset)
            || is_float($offset)
            || is_bool($offset)
            || $offset instanceof Stringable
        ) {
            return (string) $offset;
        }

        return null;
    }
}
