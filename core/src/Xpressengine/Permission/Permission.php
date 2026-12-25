<?php

/**
 * Class Permission
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpMultipleClassDeclarationsInspection */
declare(strict_types=1);

namespace Xpressengine\Permission;

use ArrayIterator;
use Illuminate\Support\Str;
use IteratorAggregate;
use JsonException;
use Traversable;
use Xpressengine\Support\Entity;

/**
 * Class Permission
 *
 * 점 표기 권한명과 권한 설정값을 함께 보관하는 권한 엔티티.
 *
 * 부모 권한을 연결해 설정값을 상속하며, 저장소 경계에서는 grants 속성을 JSON으로 직렬화한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property int $id 권한 고유 ID
 * @property string $site_key 사이트 키
 * @property string $name 점 표기 권한명
 * @property string|null $type 권한 타입
 *
 * @implements IteratorAggregate<array-key, mixed>
 */
final class Permission extends Entity implements IteratorAggregate
{
    /**
     * 저장소에 반영되는 grants 속성 키.
     */
    private const string GRANTS_KEY_NAME = 'grants';

    /**
     * 상속 체인에서 직계 부모.
     */
    private ?self $parent = null;

    /**
     * 현재 권한이 가진 로컬 grants.
     */
    private Grant $grant;

    /**
     * 권한 생성 시점에 저장소 raw grants를 정규화한다.
     *
     * @param array<array-key, mixed> $attributes
     *
     * @throws JsonException
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->initializeGrant($attributes);
    }

    /**
     * 권한 설정 상속용 배열 접근과 엔티티 속성 쓰기 경계를 분리한다.
     *
     * @param string $key 속성명
     * @param mixed $value 속성값
     */
    public function __set($key, $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * 부모 후보를 계층 규칙에 맞으면 직계 부모로 연결하고,
     * 후보가 최종 조상일 경우 기존 루트를 타고 상속 체인을 재귀적으로 완성한다.
     *
     * @param self $parentPermission 연결 시도할 부모 권한
     */
    public function addParent(self $parentPermission): void
    {
        if ($this->isDirectParent($parentPermission)) {
            $this->parent = $parentPermission;

            return;
        }

        if (filled($this->parent)) {
            $this->parent->addParent($parentPermission);
        }
    }

    /**
     * 현재 노드의 직계 부모를 반환한다.
     *
     * @return self|null 현재 권한의 직접 상속 부모, 없으면 null.
     */
    public function getParent(): ?self
    {
        return $this->parent;
    }

    /**
     * 점 표기 권한명의 계층 깊이를 반환한다.
     *
     * @return int `.` 기준 depth 카운트 결과.
     */
    public function getDepth(): int
    {
        return count(Str::of($this->name)->explode('.')->toArray());
    }

    /**
     * 현재 노드에서 직접 설정된 권한 액션 값을 읽어 반환한다.
     *
     * grant 객체는 동적 접근이 가능하므로, 배열 접근 시 null 반환이 기본 경계 값이다.
     *
     * @return mixed
     */
    public function pure(string $key)
    {
        return $this->grant->get($key);
    }

    /**
     * 주입된 grants 객체를 교체한다.
     *
     * @param Grant $grant 저장소/생성 로직에서 정규화한 grants 객체
     */
    public function setGrant(Grant $grant): void
    {
        $this->grant = $grant;
    }

    /**
     * 배열 접근을 통한 권한 설정 변경이 객체 상태를 직접 변형하지 않도록 의도적으로 no-op 처리한다.
     *
     * @param mixed $offset
     * @param mixed $value
     */
    public function offsetSet($offset, $value): void
    {
    }

    /**
     * 배열 접근을 통한 삭제가 권한 상속 규칙에 영향을 주지 않도록 no-op 처리한다.
     *
     * @param mixed $offset
     */
    public function offsetUnset($offset): void
    {
    }

    /**
     * 현재 권한에 값이 없으면 부모 권한까지 올라가며 존재 여부를 확인한다.
     *
     * @param mixed $offset 점 표기 액션 키
     */
    public function offsetExists($offset): bool
    {
        if (! is_string($offset)) {
            return false;
        }

        if ($this->hasOwnPermission($offset)) {
            return true;
        }

        if ($this->parent instanceof self) {
            return $this->parent->offsetExists($offset);
        }

        return false;
    }

    /**
     * 현재 권한에 값이 없으면 부모 권한의 설정값을 상속한다.
     *
     * @param mixed $offset 점 표기 액션 키
     */
    public function offsetGet($offset): mixed
    {
        if (! is_string($offset)) {
            return null;
        }

        $permissionValue = $this->resolveGrantValue($offset);

        if ($permissionValue !== null) {
            return $permissionValue;
        }

        if ($this->parent instanceof self) {
            return $this->parent->offsetGet($offset);
        }

        return null;
    }

    /**
     * 현재 권한의 grants를 반복 가능한 배열 속성 형태로 노출한다.
     *
     * @return Traversable<array-key, mixed> grants 속성 반복자
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->grant->getAttributes());
    }

    /**
     * 저장소가 다루는 속성 배열 형식으로 권한 설정값을 직렬화한다.
     *
     * @return array<array-key, mixed> 권한 속성 배열
     *
     * @throws JsonException
     */
    public function getAttributes(): array
    {
        $this->attributes[self::GRANTS_KEY_NAME] = json_encode(
            $this->grant->getAttributes(),
            JSON_THROW_ON_ERROR,
        );

        return $this->attributes;
    }

    /**
     * 현재 노드의 직전 depth만 차이 나는 노드인지 확인해 직계 부모 후보 여부를 판단한다.
     */
    private function isDirectParent(self $permission): bool
    {
        $currentDepth = $this->getDepth();
        $candidateDepth = count(Str::of($permission->name)->explode('.')->toArray());

        return ($currentDepth - 1) === $candidateDepth;
    }

    /**
     * 현재 노드에 해당 액션이 "직접 정의"되어 있는지 판별한다.
     *
     * @param string $offset 점 표기 액션 키
     */
    private function hasOwnPermission(string $offset): bool
    {
        $grantAttributes = $this->grant->getAttributes();

        return array_key_exists($offset, $grantAttributes) && $grantAttributes[$offset] !== null;
    }

    /**
     * 저장소에서 읽은 JSON 문자열과 테스트/생성 코드의 배열 입력을 같은 권한 설정 객체로 정규화한다.
     *
     * @param array<array-key, mixed> $attributes 초기화할 속성 배열
     *
     * @throws JsonException
     */
    private function initializeGrant(array $attributes): void
    {
        $grantData = [];
        $rawGrantData = $attributes[self::GRANTS_KEY_NAME] ?? null;

        if (is_string($rawGrantData) && filled($rawGrantData)) {
            $decodedGrantData = json_decode(
                $rawGrantData,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            );
            $grantData = is_array($decodedGrantData) ? $decodedGrantData : [];
        }

        if (is_array($rawGrantData)) {
            $grantData = $rawGrantData;
        }

        $this->setGrant(
            new Grant($grantData),
        );
    }

    /**
     * grant에서 offset 조회를 수행해 상속 판별/조회 규칙에서 공통 사용한다.
     * 문자열 키가 아닌 값은 조회 대상이 아니므로 null로 간주해 타입 경계를 명확히 한다.
     */
    private function resolveGrantValue(string $offset): mixed
    {
        return $this->grant->get($offset);
    }
}
