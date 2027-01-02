<?php

/**
 * Class CacheDecorator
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

use Illuminate\Contracts\Cache\Repository as CacheContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use JsonException;
use Psr\SimpleCache\InvalidArgumentException;
use Throwable;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;

/**
 * Class CacheDecorator
 *
 * 권한 저장소 조회를 캐시 계층으로 감싸는 데코레이터.
 *
 * 읽기 경로는 "요청 스코프 1차 캐시 + 영속 캐시 + 영속 저장소" 순으로 폴백한다.
 * 쓰기가 커밋되면 루트별 캐시 세대를 교체한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CacheDecorator implements PermissionRepository
{
    /**
     * 캐시 네임스페이스 접두어.
     */
    private string $cacheNamespace = 'permission';

    /**
     * 요청 스코프에서 동일 요청 내 중복 조회를 피하기 위한 1회성 버킷.
     *
     * @var array<string, array{generation: string, permissions: array<int, Permission>}>
     */
    private array $requestScopeCacheBuckets = [];

    /**
     * 데코레이터가 감싸는 원본 저장소와 영속 캐시 저장소를 구성한다.
     *
     * 원본 저장소는 유일한 진실 공급자이며, TTL은 영속 캐시의 노후화를 제어한다.
     */
    public function __construct(
        /**
         * 원본 권한 저장소.
         */
        private readonly PermissionRepository $permissionRepository,
        /**
         * 영속 캐시 저장소.
         */
        private readonly CacheContract $cacheContract,
        /**
         * 캐시 TTL(초).
         */
        private readonly int $cacheTtlSeconds = 3_600,
    ) {
    }

    /**
     * 단건 조회는 대상 권한이 속한 루트 단위 캐시 그룹을 재사용한다.
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws Throwable
     */
    public function findByName(?string $siteKey, string $permissionName): ?Permission
    {
        $permissionSet = $this->getCachedPermissionSetForRoot(
            $siteKey,
            $this->resolveRootPermissionName($permissionName),
        );

        return Arr::first(
            $permissionSet,
            static fn (Permission $permission): bool => $permission->name === $permissionName,
        );
    }

    /**
     * 다건 조회는 내부적으로 단건 조회를 재사용한다.
     *
     * @param array<int, string> $permissionNames
     *
     * @return Collection<int, Permission>
     */
    public function getByNames(?string $siteKey, array $permissionNames): Collection
    {
        $cachedPermissions = collect($permissionNames)->map(
            fn (string $permissionName): ?Permission => $this->findByName(
                $siteKey,
                $permissionName,
            ),
        )->filter(
            static fn (?Permission $permission): bool => $permission instanceof Permission,
        );

        return $cachedPermissions->values();
    }

    /**
     * @throws JsonException
     * @throws Throwable
     */
    public function insert(Permission $permission): Permission
    {
        $result = $this->permissionRepository->insert($permission);
        $this->invalidateRootPermissionCache($permission->site_key, $permission->name);

        return $result;
    }

    /**
     * @throws JsonException
     * @throws Throwable
     */
    public function update(Permission $permission): Permission
    {
        $result = $this->permissionRepository->update($permission);
        $this->invalidateRootPermissionCache($permission->site_key, $permission->name);

        return $result;
    }

    /**
     * @throws Throwable
     */
    public function delete(Permission $permission): int
    {
        $result = $this->permissionRepository->delete($permission);
        $this->invalidateRootPermissionCache($permission->site_key, $permission->name);

        return $result;
    }

    /**
     * 대상 권한의 상위(ancestor) 목록을 동일 루트 캐시 그룹에서 필터링해 반환한다.
     *
     * @return array<int, Permission>
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws Throwable
     */
    public function fetchAncestor(?string $siteKey, string $permissionName): array
    {
        $permissionSet = $this->getCachedPermissionSetForRoot(
            $siteKey,
            $this->resolveRootPermissionName($permissionName),
        );

        return Arr::where(
            $permissionSet,
            static fn (Permission $permission): bool => Str::startsWith(
                $permissionName,
                $permission->name.'.',
            ) && $permissionName !== $permission->name,
        );
    }

    /**
     * 대상 권한의 하위(descendant) 목록을 동일 루트 캐시 그룹에서 필터링해 반환한다.
     *
     * @return array<int, Permission>
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws Throwable
     */
    public function fetchDescendant(?string $siteKey, string $permissionName): array
    {
        $permissionSet = $this->getCachedPermissionSetForRoot(
            $siteKey,
            $this->resolveRootPermissionName($permissionName),
        );

        return Arr::where(
            $permissionSet,
            static fn (Permission $permission): bool => Str::startsWith(
                $permission->name,
                $permissionName.'.',
            ) && $permissionName !== $permission->name,
        );
    }

    /**
     * @throws Throwable
     */
    public function foster(Permission $permission, ?string $targetParentName): void
    {
        $this->permissionRepository->foster($permission, $targetParentName);
        $this->invalidateRootPermissionCache($permission->site_key, $permission->name);
        $this->invalidateRootPermissionCache($permission->site_key, $targetParentName ?? Str::afterLast($permission->name, '.'));
    }

    /**
     * @throws Throwable
     */
    public function affiliate(Permission $permission, ?string $targetParentName): void
    {
        $this->permissionRepository->affiliate($permission, $targetParentName);
        $this->invalidateRootPermissionCache($permission->site_key, $permission->name);
        $this->invalidateRootPermissionCache($permission->site_key, $targetParentName);
    }

    /**
     * 루트 단위 캐시 묶음을 조회한다.
     *
     * 1) 요청 스코프 버킷 조회
     * 2) 영속 캐시 조회
     * 3) 영속 캐시 미스 시 원본 저장소에서 루트+하위 목록을 조립해 영속 캐시 갱신
     *
     * @return array<int, Permission>
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws Throwable
     */
    private function getCachedPermissionSetForRoot(?string $siteKey, string $rootPermissionName): array
    {
        if ($this->permissionRepository instanceof DatabaseRepository && $this->permissionRepository->activeTransaction()) {
            return $this->loadPermissionSet($siteKey, $rootPermissionName);
        }

        // 조회 도중 커밋이 발생해도 이전 세대의 결과는 새 세대에서 읽히지 않는다.
        $bucket = $this->buildRequestScopeBucketKey($siteKey, $rootPermissionName);
        $generation = $this->cacheContract->remember(
            $this->buildPersistentCacheKey($bucket),
            $this->cacheTtlSeconds,
            static fn (): string => bin2hex(random_bytes(16)),
        );

        if (($this->requestScopeCacheBuckets[$bucket]['generation'] ?? null) !== $generation) {
            $key = $this->cacheNamespace.'@'.$generation;
            $permissions = $this->cacheContract->get($key);

            if ($permissions === null) {
                $permissions = $this->loadPermissionSet($siteKey, $rootPermissionName);

                if ($permissions === []) {
                    return [];
                }

                $this->cacheContract->put($key, $permissions, $this->cacheTtlSeconds);
            }

            $this->requestScopeCacheBuckets[$bucket] = compact('generation', 'permissions');
        }

        return $this->requestScopeCacheBuckets[$bucket]['permissions'];
    }

    private function loadPermissionSet(?string $siteKey, string $rootPermissionName): array
    {
        $root = $this->permissionRepository->findByName($siteKey, $rootPermissionName);

        return $root === null ? [] : array_merge(
            [$root],
            $this->permissionRepository->fetchDescendant($siteKey, $rootPermissionName),
        );
    }

    /**
     * siteKey와 root 이름 기준으로 요청 스코프 버킷 키를 조합한다.
     */
    private function buildRequestScopeBucketKey(?string $siteKey, string $rootPermissionName): string
    {
        return serialize([$siteKey, $rootPermissionName]);
    }

    /**
     * 영속 캐시 네임스페이스를 고려해 저장소 키를 구성한다.
     */
    private function buildPersistentCacheKey(string $bucketKey): string
    {
        return $this->cacheNamespace.'@generation@'.hash('sha256', $bucketKey);
    }

    /**
     * 권한명 기준으로 캐시 묶음의 공유 루트를 계산한다.
     */
    private function resolveRootPermissionName(string $permissionName): string
    {
        $permissionSegments = Str::of($permissionName)->explode('.')->all();

        return (string) reset($permissionSegments);
    }

    /**
     * 루트 캐시 묶음을 요청 스코프/영속 캐시에서 함께 삭제해 갱신 후 일관성을 유지한다.
     */
    private function invalidateRootPermissionCache(?string $siteKey, ?string $permissionName): void
    {
        if (blank($permissionName)) {
            return;
        }

        $rootCacheBucketKey = $this->buildRequestScopeBucketKey(
            siteKey: $siteKey,
            rootPermissionName: $this->resolveRootPermissionName($permissionName),
        );

        unset($this->requestScopeCacheBuckets[$rootCacheBucketKey]);
        $key = $this->buildPersistentCacheKey($rootCacheBucketKey);
        $invalidate = fn () => $this->cacheContract->forget($key);

        if ($this->permissionRepository instanceof DatabaseRepository && ($transaction = $this->permissionRepository->activeTransaction())) {
            $transaction->afterCommit($invalidate);

            return;
        }

        $invalidate();
    }
}
