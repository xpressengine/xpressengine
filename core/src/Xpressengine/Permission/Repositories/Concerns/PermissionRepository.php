<?php

/**
 * Interface PermissionRepository
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Repositories\Concerns;

use Illuminate\Support\Collection;
use JsonException;
use Throwable;
use Xpressengine\Permission\Permission;

/**
 * Interface PermissionRepository
 *
 * 권한 저장/조회 계층에 대한 계약을 정의한다.
 *
 * [책임 범위]
 * - 권한의 영속성(저장·수정·삭제)과 조회 경로를 일관되게 제공한다.
 * - 점 표기 계층(ancestor/descendant) 이동을 위한 구조 변경 명령을 분리한다.
 * - 상위 계층은 구현체의 예외 정책을 공통으로 처리할 수 있게 시그니처를 단순화한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface PermissionRepository
{
    /**
     * 지정한 사이트 키와 권한명으로 단건 권한을 조회한다.
     *
     * @throws JsonException 권한 grants 데이터 파싱 실패 시.
     * @throws Throwable 저장소 조회 실패 시.
     */
    public function findByName(?string $siteKey, string $permissionName): ?Permission;

    /**
     * 지정한 권한명 목록을 한 번에 조회해 Permission 컬렉션으로 반환한다.
     *
     * @param array<int, string> $permissionNames
     *
     * @return Collection<int, Permission>
     *
     * @throws JsonException 권한 grants 데이터 파싱 실패 시.
     * @throws Throwable 저장소 조회 실패 시.
     */
    public function getByNames(?string $siteKey, array $permissionNames): Collection;

    /**
     * 새 권한을 저장한다.
     *
     * @throws JsonException grants 직렬화/저장 준비 실패 시.
     * @throws Throwable 저장소 영속화 실패 시.
     */
    public function insert(Permission $permission): Permission;

    /**
     * 변경된 권한 속성을 영속화한다.
     *
     * @throws JsonException grants 직렬화/저장 준비 실패 시.
     * @throws Throwable 저장소 영속화 실패 시.
     */
    public function update(Permission $permission): Permission;

    /**
     * 권한을 영구 삭제하고 삭제 건수를 반환한다.
     *
     * @throws Throwable 저장소 삭제 실패 시.
     */
    public function delete(Permission $permission): int;

    /**
     * siteKey/name 기준 계층에서 자기 자신을 제외한 조상 권한 목록을 조회한다.
     *
     * @return array<int, Permission>
     *
     * @throws JsonException 권한 grants 데이터 파싱 실패 시.
     * @throws Throwable 조회 처리 실패 시.
     */
    public function fetchAncestor(?string $siteKey, string $permissionName): array;

    /**
     * siteKey/name 기준 계층에서 자기 자신을 제외한 하위 권한 목록을 조회한다.
     *
     * @return array<int, Permission>
     *
     * @throws JsonException 권한 grants 데이터 파싱 실패 시.
     * @throws Throwable 조회 처리 실패 시.
     */
    public function fetchDescendant(?string $siteKey, string $permissionName): array;

    /**
     * 대상 권한과 하위 권한을 새 부모 이름 아래로 이동한다.
     *
     * @param string|null $targetParentName 이동 대상 부모 권한명 (null이면 루트 이동)
     *
     * @throws Throwable 구조 변경 수행 중 저장소 실패 시.
     */
    public function foster(Permission $permission, ?string $targetParentName): void;

    /**
     * 부모가 없던 권한 트리를 등록된 부모 아래로 편입한다.
     *
     * @param string|null $targetParentName 편입 대상 부모 권한명 (null이면 루트로 유지)
     *
     * @throws Throwable 구조 변경 수행 중 저장소 실패 시.
     */
    public function affiliate(Permission $permission, ?string $targetParentName): void;
}
