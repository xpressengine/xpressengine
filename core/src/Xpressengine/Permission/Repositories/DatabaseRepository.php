<?php

/**
 * Class DatabaseRepository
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

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use JsonException;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;

/**
 * Class DatabaseRepository
 *
 * permissions 테이블을 직접 다루는 권한 저장소 구현체.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DatabaseRepository implements PermissionRepository
{
    /**
     * 권한 테이블명.
     */
    private const string PERMISSION_TABLE = 'permissions';

    /**
     * DB 연결을 주입받는다.
     */
    public function __construct(
        /**
         * 권한 데이터 영속성 계층의 데이터베이스 커넥션.
         */
        private VirtualConnectionInterface $virtualConnection,
    ) {
    }

    public function activeTransaction(): ?VirtualConnectionInterface
    {
        return $this->virtualConnection->transactionLevel() > 0 ? $this->virtualConnection : null;
    }

    /**
     * 사이트와 이름으로 단건 권한을 조회한다.
     *
     * @throws JsonException 권한의 grants 값 디코딩 실패 시.
     * @throws QueryException 권한 조회 쿼리 실패 시.
     */
    public function findByName(?string $siteKey, string $permissionName): ?Permission
    {
        $permissionRecord = $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'site_key', operator: '=', value: $siteKey)
            ->where(column: 'name', operator: '=', value: $permissionName)
            ->first();

        return $permissionRecord !== null
            ? $this->hydratePermission((array) $permissionRecord)
            : null;
    }

    /**
     * 이름 목록으로 권한을 일괄 조회한다.
     *
     * @param string|null $siteKey
     * @param array<int, string> $permissionNames
     *
     * @return Collection<int, Permission>
     *
     * @throws JsonException
     */
    public function getByNames(?string $siteKey, array $permissionNames): Collection
    {
        $permissionRecords = $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'site_key', operator: '=', value: $siteKey)
            ->whereIn(column: 'name', values: $permissionNames)
            ->get();

        return $permissionRecords->map(
            fn (object $row): Permission => $this->hydratePermission((array) $row),
        );
    }

    /**
     * 저장소 경계에서 생성/수정 시각을 직접 채운다.
     *
     * @throws JsonException When 저장 payload 직렬화(\JsonException)로 실패한 경우.
     * @throws QueryException DB 영속화 쿼리가 실패한 경우.
     */
    public function insert(Permission $permission): Permission
    {
        $now = $this->now();

        $timestamps = [
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $permissionId = $this->virtualConnection->table(self::PERMISSION_TABLE)->insertGetId(
            array_merge($permission->getAttributes(), $timestamps),
        );

        // DB가 발급한 식별자(id)와 생성/수정 시각을 기존 속성 위에 덮어쓰기해
        // 저장 직후 상태를 그대로 반영한 Permission 인스턴스를 재생성한다.
        $insertedAttributes = array_merge(
            $permission->getAttributes(),
            ['id' => $permissionId],
            $timestamps,
        );

        return $this->hydratePermission(
            $insertedAttributes,
        );
    }

    /**
     * 변경된 속성을 갱신하고 갱신된 스냅샷을 반환한다.
     *
     * @throws JsonException When 저장 payload 직렬화(\JsonException)로 실패한 경우.
     * @throws QueryException DB 갱신 쿼리가 실패한 경우.
     */
    public function update(Permission $permission): Permission
    {
        $changedAttributes = $permission->getDirty();

        $timestamps = [];

        // 변경된 항목이 있을 때만 실제 UPDATE를 수행하고,
        // 수정 시각(updated_at)을 갱신해 영속 상태의 최신성을 유지한다.
        if (filled($changedAttributes)) {
            $timestamps = [
                'updated_at' => $this->now(),
            ];

            $this->virtualConnection->table(self::PERMISSION_TABLE)
                ->where(column: 'id', operator: '=', value: $permission->id)
                ->update(
                    array_merge($changedAttributes, $timestamps),
                );
        }

        return $this->hydratePermission(
            array_merge(
                $permission->getOriginal(),
                $changedAttributes,
                $timestamps,
            ),
        );
    }

    /**
     * 식별자 기준으로 영속 데이터에서 삭제하고 삭제 건수를 반환한다.
     *
     * @throws QueryException 삭제 쿼리 수행이 실패한 경우.
     */
    public function delete(Permission $permission): int
    {
        return $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'id', operator: '=', value: $permission->id)
            ->delete();
    }

    /**
     * 현재 이름의 상위 계층을 조회한다. 자기 자신은 제외한다.
     *
     * @param string|null $siteKey
     *
     * @return array<int, Permission>
     *
     * @throws JsonException
     */
    public function fetchAncestor(?string $siteKey, string $permissionName): array
    {
        $ancestorNames = $this->resolveAncestorNames(
            $permissionName,
        );

        if (blank($ancestorNames)) {
            return [];
        }

        $ancestorRecords = $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'site_key', operator: '=', value: $siteKey)
            ->whereIn(column: 'name', values: $ancestorNames)
            ->get()
            ->map(
                fn (object $row): Permission => $this->hydratePermission((array) $row),
            );

        return $ancestorRecords->all();
    }

    /**
     * 현재 이름 아래의 하위 권한 전체를 조회한다. 자기 자신은 제외한다.
     *
     * @param string|null $siteKey
     *
     * @return array<int, Permission>
     *
     * @throws JsonException
     */
    public function fetchDescendant(?string $siteKey, string $permissionName): array
    {
        $descendantRecords = $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'site_key', operator: '=', value: $siteKey)
            ->where(column: 'name', operator: 'like', value: $permissionName.'.%')
            ->where(column: 'name', operator: '<>', value: $permissionName)
            ->get()
            ->map(
                fn (object $row): Permission => $this->hydratePermission((array) $row),
            );

        return $descendantRecords->all();
    }

    /**
     * 대상 권한과 하위 권한을 동일 패턴으로 이동한다.
     *
     * - $targetParentName가 null이면 루트로 승격.
     * - 그렇지 않으면 새 부모(prefix)로 접두어를 붙여 갱신.
     *
     * @throws QueryException 트리 이동 쿼리 실행이 실패한 경우.
     */
    public function foster(Permission $permission, ?string $targetParentName): void
    {
        $builder = $this->buildSubtreeScopeQuery(
            $permission,
        );

        $nameSegments = Str::of($permission->name)->explode('.')->all();

        array_pop($nameSegments);
        $currentParentName = implode('.', $nameSegments);

        // targetParentName이 null이면 현재 위치에서 루트로 승격한다.
        // 기존 자기 자신 접두부를 제거하고, 나머지 하위 경로만 유지해 이름을 단축한다.
        if ($targetParentName === null) {
            $builder->update([
                'name' => $this->virtualConnection->raw(sprintf(
                    'substr(`name`, length(%s) + 2)',
                    $this->quoteSqlString($currentParentName),
                )),
            ]);

            return;
        }

        // targetParentName이 존재하면, 기존 루트 이후 경로를 새 부모 접두부에 붙여
        // 하위 트리를 포함한 전체 subtree 이름을 일괄 리명명한다.
        $builder->update([
            'name' => $this->virtualConnection->raw(sprintf(
                'concat(%s, substr(`name`, length(%s) + 1))',
                $this->quoteSqlString($targetParentName),
                $this->quoteSqlString($currentParentName),
            )),
        ]);

    }

    /**
     * 루트 권한을 기존 부모 아래로 편입할 때 하위 권한명도 함께 이동한다.
     *
     * @throws QueryException 트리 합류 쿼리 실행이 실패한 경우.
     */
    public function affiliate(Permission $permission, ?string $targetParentName): void
    {
        if ($targetParentName === null) {
            return;
        }

        $builder = $this->buildSubtreeScopeQuery(
            $permission,
        );

        $builder->update([
            'name' => $this->virtualConnection->raw(sprintf(
                'concat(%s, %s, `name`)',
                $this->quoteSqlString($targetParentName),
                $this->quoteSqlString('.'),
            )),
        ]);
    }

    /**
     * DB 저장용 현재 시각 문자열을 계산한다.
     */
    public function now(): string
    {
        return Carbon::now()->format('Y-m-d H:i:s');
    }

    /**
     * 로우 배열을 Permission 객체로 변환한다.
     *
     * @throws JsonException When 권한 grants 형식이 JSON 파싱 가능한 형태가 아닐 때.
     */
    private function hydratePermission(array $permissionAttributes): Permission
    {
        $permission = new Permission($permissionAttributes);
        $permission->exists = true;

        return $permission;
    }

    /**
     * 권한명에서 상위 권한명 목록을 계산한다.
     *
     * @return array<int, string>
     */
    private function resolveAncestorNames(string $permissionName): array
    {
        $segments = explode('.', $permissionName);
        array_pop($segments);

        $ancestorPermissionNames = [];
        $currentSegments = [];

        foreach ($segments as $segment) {
            $currentSegments[] = $segment;
            $ancestorPermissionNames[] = implode('.', $currentSegments);
        }

        return $ancestorPermissionNames;
    }

    /**
     * raw SQL 표현식에 포함되는 문자열 리터럴을 SQL 문법 기준으로 이스케이프한다.
     *
     * Query Builder 바인딩을 쓸 수 없는 UPDATE 표현식 내부 문자열에만 사용한다.
     */
    private function quoteSqlString(string $value): string
    {
        return "'".str_replace(
            ['\\', "'"],
            ['\\\\', "''"],
            $value,
        )."'";
    }

    /**
     * 대상 권한과 하위 트리를 동시에 갱신하기 위한 공통 쿼리 스코프를 만든다.
     */
    private function buildSubtreeScopeQuery(Permission $permission): Builder
    {
        return $this->virtualConnection->table(self::PERMISSION_TABLE)
            ->where(column: 'site_key', operator: '=', value: $permission->site_key)
            ->where(
                function ($query) use ($permission): void {
                    $query->where(
                        column: 'name',
                        operator: '=',
                        value: $permission->name,
                    )->orWhere(
                        column: 'name',
                        operator: 'like',
                        value: $permission->name.'.%',
                    );
                },
            );
    }
}
