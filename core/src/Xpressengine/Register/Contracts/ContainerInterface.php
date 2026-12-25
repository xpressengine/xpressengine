<?php

/**
 * Interface ContainerInterface
 *
 * @category    Register
 * @package     Xpressengine\Register\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Register\Contracts;

use ArrayAccess;

/**
 * Interface ContainerInterface
 *
 * 전역 레지스트리 구현체가 따라야 하는 조회·갱신 계약이다.
 *
 * @category    Register
 * @package     Xpressengine\Register\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface ContainerInterface extends ArrayAccess
{
    /**
     * 주어진 키가 존재하는지 확인한다.
     */
    public function has(string $key): bool;

    /**
     * 기본값 대체를 포함해 레지스트리 값을 조회한다.
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 단일 키 또는 키-값 집합을 저장한다.
     *
     * @param string|array<string, mixed> $key
     */
    public function set(string|array $key, mixed $value = null): void;

    /**
     * 값이 비어 있을 때만 새 항목을 등록한다.
     */
    public function add(string $key, mixed $value): void;

    /**
     * 배열 값의 앞쪽에 항목을 추가한다.
     */
    public function prepend(string $key, mixed $value): void;

    /**
     * 배열 값의 뒤쪽에 항목을 추가하거나 식별자 키로 저장한다.
     */
    public function push(string $key, mixed $id, mixed $value = null): void;

    /**
     * 등록된 전체 항목을 반환한다.
     *
     * @return array<string, mixed>
     */
    public function all(): array;
}
