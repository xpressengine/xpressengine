<?php

/**
 * Class MemoryDecorator
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Repositories;

use Illuminate\Support\Collection;
use JsonException;
use Throwable;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;

/**
 * Class MemoryDecorator
 *
 * 요청 생명주기 안에서 권한 조회 결과를 재사용하는 메모리 데코레이터입니다.
 *
 * 영속 캐시가 비활성화된 환경에서도 같은 요청의 반복 조회를 줄이는 것이
 * 목적입니다. 쓰기 계열 작업은 계층 영향 범위를 정밀 계산하지 않고 요청
 * 메모리 캐시 전체를 비워 오래된 권한 결과가 재사용되지 않게 합니다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MemoryDecorator implements PermissionRepository
{
    /**
     * 요청 안에서만 유지되는 조회 결과 캐시입니다.
     */
    private array $requestCache = [];

    public function __construct(
        /**
         * 실제 조회와 변경을 위임할 저장소입니다.
         */
        private readonly PermissionRepository $repository,
    ) {
    }

    /**
     * 같은 사이트 키와 권한명의 단일 조회 결과를 요청 안에서 재사용합니다.
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function findByName(?string $siteKey, string $permissionName): ?Permission
    {
        return $this->remember('findByName', $siteKey, $permissionName, function () use ($siteKey, $permissionName): ?Permission {
            return $this->repository->findByName($siteKey, $permissionName);
        });
    }

    /**
     * 같은 이름 목록의 다건 조회 결과를 요청 안에서 재사용합니다.
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function getByNames(?string $siteKey, array $permissionNames): Collection
    {
        return $this->remember('getByNames', $siteKey, serialize($permissionNames), function () use ($siteKey, $permissionNames): Collection {
            return $this->repository->getByNames($siteKey, $permissionNames);
        });
    }

    /**
     * 생성 이후 같은 요청의 기존 조회 결과가 재사용되지 않도록 비웁니다.
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function insert(Permission $permission): Permission
    {
        $this->flushRequestCache();

        return $this->repository->insert(
            $permission,
        );
    }

    /**
     * 갱신 이후 같은 요청의 기존 조회 결과가 재사용되지 않도록 비웁니다.
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function update(Permission $permission): Permission
    {
        $this->flushRequestCache();

        return $this->repository->update(
            $permission,
        );
    }

    /**
     * 삭제 이후 같은 요청의 기존 조회 결과가 재사용되지 않도록 비웁니다.
     *
     * @throws Throwable
     */
    public function delete(Permission $permission): int
    {
        $this->flushRequestCache();

        return $this->repository->delete(
            $permission,
        );
    }

    /**
     * 같은 상위 경로 조회 결과를 요청 안에서 재사용합니다.
     *
     * @return array<int, Permission>
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function fetchAncestor(?string $siteKey, string $permissionName): array
    {
        return $this->remember('ancestor', $siteKey, $permissionName, function () use ($siteKey, $permissionName): array {
            return $this->repository->fetchAncestor($siteKey, $permissionName);
        });
    }

    /**
     * 같은 하위 경로 조회 결과를 요청 안에서 재사용합니다.
     *
     * @return array<int, Permission>
     *
     * @throws JsonException
     * @throws Throwable
     */
    public function fetchDescendant(?string $siteKey, string $permissionName): array
    {
        return $this->remember('descendant', $siteKey, $permissionName, function () use ($siteKey, $permissionName): array {
            return $this->repository->fetchDescendant($siteKey, $permissionName);
        });
    }

    /**
     * 계층 이동 이후 요청 메모리 캐시를 비웁니다.
     *
     * @throws Throwable
     */
    public function foster(Permission $permission, ?string $targetParentName): void
    {
        $this->flushRequestCache();

        $this->repository->foster(
            $permission,
            $targetParentName,
        );
    }

    /**
     * 계층 편입 이후 요청 메모리 캐시를 비웁니다.
     *
     * @throws Throwable
     */
    public function affiliate(Permission $permission, ?string $targetParentName): void
    {
        $this->flushRequestCache();

        $this->repository->affiliate(
            $permission,
            $targetParentName,
        );
    }

    /**
     * 저장소 작업과 조회 키 조합별로 콜백 결과를 한 번만 계산합니다.
     *
     * null 결과도 그대로 저장해 같은 요청에서 반복 miss 조회가 발생하지 않게 합니다.
     */
    private function remember(string $operation, ?string $siteKey, string $lookupKey, callable $callback): mixed
    {
        $cacheKey = $this->makeRequestCacheKey(
            $operation,
            $siteKey,
            $lookupKey,
        );

        if (array_key_exists($cacheKey, $this->requestCache) === false) {
            $this->requestCache[$cacheKey] = $callback();
        }

        return $this->requestCache[$cacheKey];
    }

    /**
     * 요청 메모리 캐시 전체를 비웁니다.
     */
    private function flushRequestCache(): void
    {
        $this->requestCache = [];
    }

    /**
     * 메서드 이름, 사이트 키, 조회 키를 조합해 메모리 캐시 키를 만듭니다.
     */
    private function makeRequestCacheKey(string $operation, ?string $siteKey, string $lookupKey): string
    {
        return serialize([$operation, $siteKey, $lookupKey]);
    }
}
