<?php

/**
 * Trait PermissionSupport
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

use App\Facades\XePermission;
use App\Facades\XeSite;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Trait PermissionSupport
 *
 * 권한 설정 화면과 저장 흐름에서 반복되는 권한 입력 변환을 한 곳에 집약한다.
 *
 * [Scope]
 * - 권한 액션 목록을 화면 전달용 구조로 정규화
 * - 요청/배열 입력을 Grant 구조로 변환
 * - XePermission 파사드의 등록/이동/삭제 진입점을 일관되게 위임
 *
 * @category    Permission
 * @package     Xpressengine\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait PermissionSupport
{
    private const string MODE_MANUAL = 'manual';

    private const string MODE_INHERIT = 'inherit';

    private const array ALLOWED_GRANT_KEYS = [
        Grant::RATING_TYPE,
        Grant::GROUP_TYPE,
        Grant::USER_TYPE,
        Grant::EXCEPT_TYPE,
        Grant::EXCEPT_GROUP_TYPE,
        Grant::VGROUP_TYPE,
    ];

    /**
     * 부모 권한이 있는 액션은 화면에서 상속/수동 모드를 구분할 수 있게 모드 값을 함께 내려준다.
     *
     * @param string $key 권한 식별자
     * @param array<int, string>|string $abilities 화면에서 조작 가능한 액션 목록
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     *
     * @return array<string, array<string, mixed>> 액션 키 기준으로 정규화된 화면 전달값
     */
    public function getPermArguments(string $key, array|string $abilities, ?string $siteKey = null): array
    {
        $siteKey ??= XeSite::getCurrentSiteKey();

        /** @var Permission $permission */
        $permission = XePermission::getOrNew($key, $siteKey);

        $modeResolver = (static fn (string $action): string => $permission->pure($action) ? self::MODE_MANUAL : self::MODE_INHERIT);

        return Arr::mapWithKeys(
            Arr::wrap($abilities),
            static function (string $ability) use ($permission, $modeResolver): array {
                $argument = [
                    'grant' => $permission[$ability],
                    'title' => $ability,
                ];

                if ($permission->getParent()) {
                    $argument = array_merge($argument, [
                        'mode' => $modeResolver($ability),
                    ]);
                }

                return [
                    $ability => $argument,
                ];
            },
        );
    }

    /**
     * Request 입력을 바탕으로 Grant를 만들고 지정 권한 키로 저장/갱신한다.
     *
     * @param Request $request 입력 소스
     * @param string $key 권한 저장 키
     * @param array<int, string>|string $abilities 저장할 권한 액션 목록
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     */
    public function permissionRegister(
        Request $request,
        string $key,
        array|string $abilities,
        ?string $siteKey = null,
    ): Permission {
        $siteKey ??= XeSite::getCurrentSiteKey();

        $grant = $this->makeGrant(
            $request->all(),
            $abilities,
        );

        return $this->permissionRegisterGrant($key, $grant, $siteKey);
    }

    /**
     * 배열 입력을 바탕으로 Grant를 만들고 지정 권한 키로 저장/갱신한다.
     *
     * @param array<string, mixed> $inputs
     * @param string $key 권한 저장 키
     * @param array<int, string>|string $abilities 저장할 권한 액션 목록
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     */
    public function permissionRegisterArray(
        array $inputs,
        string $key,
        array|string $abilities,
        ?string $siteKey = null,
    ): Permission {
        $siteKey ??= XeSite::getCurrentSiteKey();

        $grant = $this->makeGrant(
            $inputs,
            $abilities,
        );

        return $this->permissionRegisterGrant($key, $grant, $siteKey);
    }

    /**
     * 외부에서 이미 구성된 Grant를 전달받아 직접 등록/갱신한다.
     *
     * grant가 없으면 빈 Grant를 생성해 상속 규칙이 유지된 기본 상태로 저장한다.
     *
     * @param string $key 권한 식별자
     * @param Grant|null $grant 입력으로부터 생성된 Grant 객체
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     */
    public function permissionRegisterGrant(string $key, ?Grant $grant = null, ?string $siteKey = null): Permission
    {
        $siteKey ??= XeSite::getCurrentSiteKey();
        $grant = $grant instanceof Grant ? $grant : new Grant;

        return XePermission::register($key, $grant, $siteKey);
    }

    /**
     * 권한 키 기준으로 등록된 설정을 삭제한다.
     *
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     */
    public function permissionUnregister(string $key, ?string $siteKey = null): void
    {
        $siteKey ??= XeSite::getCurrentSiteKey();

        XePermission::destroy($key, $siteKey);
    }

    /**
     * 현재/지정 사이트에서 권한 위치를 이동한다.
     *
     * @param string $from 이동 대상 권한 키
     * @param string $to 이동할 상위 또는 대상 키
     * @param string|null $siteKey 현재 사이트가 기본값인 사이트 키
     */
    public function permissionMove(string $from, string $to, ?string $siteKey = null): void
    {
        $siteKey ??= XeSite::getCurrentSiteKey();

        XePermission::move(XePermission::get($from, $siteKey), $to);
    }

    /**
     * 입력 배열에서 액션별 Grant 값을 수집해 Grant 객체를 생성한다.
     *
     * @param array<string, mixed> $inputs
     * @param array<int, string>|string $abilities
     */
    protected function makeGrant(array $inputs, array|string $abilities): Grant
    {
        $grant = new Grant;

        foreach (Arr::wrap($abilities) as $ability) {
            $grantData = $this->makeGrantData($inputs, $ability);

            if (filled($grantData)) {
                $grant->setAction($ability, $grantData);
            }
        }

        return $grant;
    }

    /**
     * 상속 모드는 저장하지 않아 부모 권한 설정값 상속이 유지되도록 null을 반환한다.
     *
     * @param array<string, mixed> $inputs
     *
     * @return array<string, mixed>|null
     */
    protected function makeGrantData(array $inputs, string $ability): ?array
    {
        if (Arr::get($inputs, $ability.'Mode') === self::MODE_INHERIT) {
            return null;
        }

        $abilityInputPattern = "{$ability}*";

        $grantData = array_filter(
            $inputs,
            static fn (string $inputKey): bool => Str::is($abilityInputPattern, $inputKey),
            ARRAY_FILTER_USE_KEY,
        );

        $grants = [];

        foreach ($grantData as $inputKey => $value) {
            $key = Str::camel(Str::replace($ability, '', (string) $inputKey));
            $key = $key === 'vGroup' ? Grant::VGROUP_TYPE : $key;

            // 화이트리스트 외 타입은 필터링해 잘못된 입력 키가 Grant로 유입되는 것을 차단한다.
            if (! in_array($key, self::ALLOWED_GRANT_KEYS, true)) {
                continue;
            }

            if ($key !== Grant::RATING_TYPE) {
                $options = is_string($value) ? array_map(
                    trim(...),
                    explode(',', $value),
                ) : Arr::wrap($value);
                $value = array_values(array_filter($options, static fn (mixed $item): bool => filled($item)));
            }

            $grants[$key] = $value;
        }

        return $grants;
    }
}
