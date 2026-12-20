<?php

/**
 * Class ToggleMenuController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Facades\XeToggleMenu;
use App\Http\Requests\ToggleMenu\ToggleMenuIndexRequest;
use App\Http\Requests\ToggleMenu\ToggleMenuSettingRequest;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\RedirectResponse;
use Throwable;
use Xpressengine\Presenter\Presentable;
use Xpressengine\ToggleMenu\Constructs\AbstractToggleMenu;
use Xpressengine\ToggleMenu\Stores\ToggleMenuConfigStore;

/**
 * 토글 메뉴 조회와 설정 저장 요청을 프레젠터/핸들러 경계로 조율한다.
 *
 * - 조회 요청에서는 토글 메뉴 런타임 구현체를 API/부분 렌더링 응답으로 변환한다.
 * - 설정 저장 요청에서는 FormRequest가 정규화한 입력을 ToggleMenu 설정 저장소에 위임한다.
 * - 토글 메뉴 표현 자체는 `AbstractToggleMenu::toArray()` 계약을 사용해 일관된 payload로 유지한다.
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuController extends Controller
{
    /**
     * 토글 메뉴 항목 목록을 API 응답 형태로 반환한다.
     *
     * 조회용 request가 정규화한 문맥으로 활성 토글 메뉴를 해석하고, 노출 가능한 항목만 JSON payload로 내보낸다.
     *
     * @throws BindingResolutionException
     */
    public function get(ToggleMenuIndexRequest $request): Presentable
    {
        $toggleMenuItems = XeToggleMenu::getItems(
            $request->targetType(),
            $request->instanceId(),
            $request->identifier(),
        );
        $serializedItems = $this->serializeToggleMenuItems($toggleMenuItems);

        return XePresenter::makeApi($serializedItems);
    }

    /**
     * 토글 메뉴 항목 목록을 부분 렌더링 HTML 응답으로 반환한다.
     *
     * 동일한 토글 메뉴 payload를 skin 렌더링 컨텍스트에 주입해, 설정 UI가 재사용할 수 있는 HTML 조각으로 변환한다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    public function getPage(ToggleMenuIndexRequest $request): Presentable
    {
        $toggleMenuItems = XeToggleMenu::getItems(
            $request->targetType(),
            $request->instanceId(),
            $request->identifier(),
        );

        return api_render('toggleMenu.get', ['items' => $this->serializeToggleMenuItems($toggleMenuItems)]);
    }

    /**
     * 토글 메뉴 활성화 설정을 저장한 뒤 관리 화면으로 되돌린다.
     *
     * 상속 모드와 명시 활성화 목록을 분기해 현재 범위 설정을 갱신하고, 완료 후에는 지정된 URL 또는 기본 메뉴 설정 화면으로 이동한다.
     *
     * @param ToggleMenuSettingRequest $request
     * @param ToggleMenuConfigStore $toggleMenuConfigStore
     * @return RedirectResponse
     */
    public function postSetting(ToggleMenuSettingRequest $request, ToggleMenuConfigStore $toggleMenuConfigStore): RedirectResponse
    {
        $targetType = $request->targetType();
        $instanceId = $request->instanceId();
        $activatedItemKeys = $request->activatedItemKeys();

        if ($request->shouldInheritActivation()) {
            $toggleMenuConfigStore->clearInstanceScopedActivation($targetType, $instanceId);
        } else {
            XeToggleMenu::setActivates($targetType, $instanceId, $activatedItemKeys);
        }

        $redirectTo = $request->redirectTo();

        if ($redirectTo !== null) {
            return redirect($redirectTo);
        }

        return redirect()->route('settings.menu.index');
    }

    /**
     * 토글 메뉴 구현체를 프론트엔드 응답 payload로 직렬화한다.
     *
     * 개별 구현체의 `allows()` 결과를 마지막 노출 게이트로 사용해, 권한상 표시하면 안 되는 항목은 응답에서 제거한다.
     *
     * @param iterable<AbstractToggleMenu> $toggleMenuItems
     * @return array<int, array{
     *     text: string,
     *     type: string,
     *     action: string,
     *     script: string|null,
     *     icon: string|null
     * }>
     */
    private function serializeToggleMenuItems(iterable $toggleMenuItems): array
    {
        $serializedItems = [];

        foreach ($toggleMenuItems as $toggleMenuItem) {
            if ((bool) $toggleMenuItem->allows() === false) {
                continue;
            }

            $serializedItems[] = $toggleMenuItem->toArray();
        }

        return $serializedItems;
    }
}
