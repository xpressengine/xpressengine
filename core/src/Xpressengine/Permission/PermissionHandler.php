<?php

/**
 * Class PermissionHandler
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

use App\Facades\XeSite;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;
use Xpressengine\Permission\Exceptions\InvalidArgumentException;
use Xpressengine\Permission\Exceptions\NoParentException;
use Xpressengine\Permission\Exceptions\PermissionException;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;

/**
 * Class PermissionHandler
 *
 * Permission 계층 규칙을 저장소 경계 안에서 조회/생성/이동한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class PermissionHandler
{
    public function __construct(
        private PermissionRepository $permissionRepository,
    ) {
    }

    /**
     * 권한 단건 조회 후 권한 체계에서 상속 계산에 필요한 ancestor 체인을 주입한다.
     *
     * 조회되지 않은 키는 null로 반환해 호출자가 생성/초기화 경로를 스스로 선택할 수 있게 한다.
     *
     * @throws PermissionException 권한 조회/상속 조립 과정에서 예외가 발생한 경우.
     */
    public function get(string $name, ?string $siteKey = null): ?Permission
    {
        return $this->withRepositoryProtection(
            function () use ($name, $siteKey): ?Permission {
                $siteKey ??= XeSite::getCurrentSiteKey();

                $foundPermission = $this->permissionRepository->findByName(
                    $siteKey,
                    $name,
                );

                if ($foundPermission instanceof Permission) {
                    $this->setAncestor($foundPermission);
                }

                return $foundPermission;
            },
        );
    }

    /**
     * 여러 권한을 siteKey 단위로 일괄 조회해 key-name 인덱스로 정규화한다.
     *
     * 부모 연결 규칙은 조회-정규화 파이프라인 안에서 일괄 적용되어, 배치 처리에서도
     * 상속 해석이 동일한 전제를 유지한다.
     *
     * @param array<int, string> $names
     *
     * @return Collection<string, Permission>
     *
     * @throws PermissionException 권한 조회/상속 조립 과정에서 저장소 예외가 발생한 경우.
     */
    public function getManyWithNames(array $names, ?string $siteKey = null): Collection
    {
        return $this->withRepositoryProtection(
            function () use ($names, $siteKey): Collection {
                $siteKey ??= XeSite::getCurrentSiteKey();

                return $this->permissionRepository->getByNames($siteKey, $names)->map(
                    function (Permission $permission): Permission {
                        $this->setAncestor($permission);

                        return $permission;
                    },
                )->mapWithKeys(
                    static fn (Permission $permission) => [
                        $permission->name => $permission,
                    ],
                );
            },
        );
    }

    /**
     * 편집 준비용 permission을 반환한다. 기존 데이터가 없으면 인스턴스만 생성한 뒤
     * siteKey/name을 선반영해 호출부가 곧바로 화면/폼 흐름에 주입할 수 있게 한다.
     */
    public function getOrNew(string $name, ?string $siteKey = null): Permission
    {
        return $this->withRepositoryProtection(
            function () use ($name, $siteKey): Permission {
                $siteKey ??= XeSite::getCurrentSiteKey();
                $permission = $this->get($name, $siteKey);

                if (! $permission instanceof Permission) {
                    $permission = $this->newItem();
                    $permission->site_key = $siteKey;
                    $permission->name = $name;
                }

                $this->setAncestor($permission);

                return $permission;
            },
        );
    }

    /**
     * persist되지 않은 새 Permission 인스턴스를 반환한다.
     */
    public function newItem(): Permission
    {
        return new Permission;
    }

    /**
     * 권한을 갱신/생성한다.
     *
     * 점 구분 규칙이 있는 권한 트리는 부모 미존재 상태에서 저장할 수 없으므로,
     * 부모 키가 비어 있으면 재귀적으로 부모를 먼저 등록해 계층 무결성을 맞춘다.
     *
     * @throws PermissionException 영속화/조회 단계에서 예외가 발생한 경우.
     */
    public function register(string $name, Grant $grant, ?string $siteKey = null): Permission
    {
        return $this->withRepositoryProtection(
            function () use ($name, $grant, $siteKey): Permission {
                $siteKey ??= XeSite::getCurrentSiteKey();
                $permission = $this->getOrNew($name, $siteKey);

                $sepPos = strrpos($name, needle: '.');

                if ($sepPos !== false) {
                    $parentName = Str::substr($name, 0, $sepPos);

                    if (! $this->permissionRepository->findByName(
                        $siteKey,
                        $parentName,
                    ) instanceof Permission) {
                        $this->register($parentName, $grant, $siteKey);
                    }
                }

                $permission->setGrant(
                    $grant,
                );

                if ($permission->exists !== true) {
                    return $this->permissionRepository->insert($permission);
                }

                return $this->permissionRepository->update($permission);
            },
        );
    }

    /**
     * 사이트 단위로 단건 삭제한다. 대상이 없으면 no-op로 종료한다.
     *
     * @throws PermissionException 저장소 처리에서 예외가 발생한 경우.
     */
    public function destroy(string $name, ?string $siteKey = null): void
    {
        $this->withRepositoryProtection(function () use ($name, $siteKey): void {
            $siteKey ??= XeSite::getCurrentSiteKey();

            if (($permission = $this->get($name, $siteKey)) instanceof Permission) {
                $this->permissionRepository->delete($permission);
            }
        });
    }

    /**
     * 부모를 변경할 때 타입 불일치/미존재 부모를 선검증해 리포지토리 제약 위반을 선차단한다.
     *
     * @throws InvalidArgumentException 유효하지 않은 인자 또는 타입 불일치 시
     * @throws NoParentException 부모 권한을 찾을 수 없는 경우
     * @throws PermissionException 영구화/조회 단계에서 예외가 발생한 경우.
     */
    public function move(Permission $permission, ?string $to = null): void
    {
        $this->withRepositoryProtection(
            function () use ($permission, $to): void {
                $targetParent = null;

                if ($to !== null) {
                    $targetParent = $this->permissionRepository->findByName(
                        $permission->site_key,
                        $to,
                    );
                }

                // 부모 이동 요청이 있을 때: 부모가 없거나 타입이 다르면 조기 예외로 구조 무결성을 즉시 차단한다.
                if (
                    ($to !== null && ! $targetParent instanceof Permission)
                    || ($targetParent instanceof Permission && $permission->type !== $targetParent->type)
                ) {
                    throw new InvalidArgumentException([
                        'arg' => $to,
                    ]);
                }

                $parent = $permission->getParent();

                if (! $parent instanceof Permission) {
                    if ($permission->getDepth() !== 1) {
                        throw new NoParentException([
                            'name' => $permission->name,
                        ]);
                    }

                    $this->permissionRepository->affiliate($permission, $to);

                    return;
                }

                $this->permissionRepository->foster($permission, $to);
            },
        );
    }

    /**
     * ancestor를 깊이 높은 부모부터 선처리해 Permission 트리의 상속 순서를 고정한다.
     *
     * @throws PermissionException 저장소 조회/상속 조립 과정에서 예외가 발생한 경우.
     */
    protected function setAncestor(Permission $permission): void
    {
        $this->withRepositoryProtection(
            function () use ($permission): void {
                $ancestors = $this->permissionRepository->fetchAncestor(
                    $permission->site_key,
                    $permission->name,
                );

                // 조상 권한을 깊은 쪽부터 정렬해 하위 권한에 상속이 누락되지 않도록 순서를 고정한다.
                usort($ancestors, static fn (Permission $a, Permission $b) => $b->getDepth() <=> $a->getDepth());

                foreach ($ancestors as $ancestor) {
                    $permission->addParent($ancestor);
                }
            },
        );
    }

    /**
     * 저장소/트랜잭션 경계에서 발생한 예외를 권한 예외로 표준화해 상위 계층에서 일관되게 처리한다.
     *
     * @param callable(): mixed $operation
     *
     * @throws PermissionException 저장소 연산을 수행하던 중 예외가 발생한 경우.
     */
    private function withRepositoryProtection(callable $operation): mixed
    {
        try {
            return $operation();
        } catch (PermissionException $permissionException) {
            throw $permissionException;
        } catch (Throwable $throwable) {
            throw PermissionException::withMessage(
                message: $throwable->getMessage(),
                code: (int) $throwable->getCode(),
                previous: $throwable,
            );
        }
    }
}
