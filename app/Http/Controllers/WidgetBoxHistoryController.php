<?php

/**
 * Class WidgetBoxHistoryController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Facades\XeSite;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Xpressengine\Skin\Exceptions\SkinNotFoundException;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Exceptions\NotFoundWidgetBoxException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetBoxHistoryException;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetBoxHistoryController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxHistoryController extends Controller
{
    /**
     * @param string $widgetboxId
     */
    public function index(WidgetBoxHandler $widgetBoxHandler, $widgetboxId)
    {
        $widgetbox = $widgetBoxHandler->find($widgetboxId);

        if ($widgetbox === null) {
            throw new NotFoundWidgetBoxException();
        }

        if (Gate::denies('update', $widgetbox)) {
            throw new AccessDeniedHttpException();
        }

        /** @var Collection $histories */
        $histories = WidgetBoxHistory::whereWidgetbox($widgetbox)->orderBy(
            WidgetBoxField::ID,
            'desc'
        )->get();

        // 목록 응답은 비교/선택에 필요한 메타 정보만 노출하고, 원본 payload는 상세 조회에서만 반환한다.
        $histories->each(function (WidgetBoxHistory $history) {
            $history->makeHidden([
                WidgetBoxField::WIDGETBOX_ID,
                WidgetBoxField::SITE_KEY,
                WidgetBoxField::CONTENT,
                WidgetBoxField::OPTIONS,
            ]);
        });

        return XePresenter::makeApi($histories->toArray());
    }

    /**
     * WidgetBox 이력의 presenter와 편집용 content payload를 반환한다.
     *
     * @param int|string $historyId
     *
     * @throws NotFoundWidgetBoxHistoryException 요청한 widgetbox 이력을 찾을 수 없는 경우
     * @throws SkinNotFoundException 저장된 skin id가 등록되어 있으나 class를 찾을 수 없는 경우
     * @throws RuntimeException XeWidget/XeSkin facade root가 설정되지 않은 경우
     */
    public function code(WidgetBoxHandler $widgetBoxHandler, $historyId)
    {
        /** @var WidgetBoxHistory $widgetBoxHistory */
        $widgetBoxHistory = WidgetBoxHistory::findOrFail($historyId);

        if ($widgetBoxHistory === null) {
            throw new NotFoundWidgetBoxHistoryException();
        }

        $this->assertSiteScope(
            $widgetBoxHistory,
        );

        $widgetBoxId = $widgetBoxHistory->getWidgetBoxId();

        if (! is_string($widgetBoxId) && ! is_int($widgetBoxId)) {
            throw new NotFoundWidgetBoxHistoryException();
        }

        $widgetBox = $widgetBoxHandler->find(
            (string) $widgetBoxId,
        );

        if ($widgetBox === null) {
            throw new NotFoundWidgetBoxHistoryException();
        }

        if (Gate::denies(WidgetBoxPolicy::UPDATE, $widgetBox)) {
            throw new AccessDeniedHttpException();
        }

        return XePresenter::makeApi([
            WidgetBoxField::PRESENTER => $widgetBoxHistory->getPresenter(),
            'data' => $widgetBoxHistory->getEditorData(),
            WidgetBoxField::OPTIONS => $widgetBoxHistory->getOptions(),
        ]);
    }

    /**
     * 직접 history id 조회에서도 현재 site scope를 벗어난 이력은 존재하지 않는 것처럼 처리한다.
     *
     * history id는 auto increment라 site 간 추측 가능성이 있으므로,
     * permission 검사 전에 site_key 경계를 먼저 닫아 cross-site payload 노출을 막는다.
     *
     * @throws NotFoundWidgetBoxHistoryException
     */
    private function assertSiteScope(WidgetBoxHistory $widgetBoxHistory): void
    {
        $historySiteKey = $widgetBoxHistory->getSiteKey();
        $currentSiteKey = $this->currentSiteKey();

        // site 경계 밖 history는 권한 판단 전에 조회 실패로 숨겨 payload 존재 여부를 노출하지 않는다.
        if (
            $historySiteKey === null
            || $currentSiteKey === null
            || $historySiteKey !== $currentSiteKey
        ) {
            throw new NotFoundWidgetBoxHistoryException();
        }
    }

    /**
     * 현재 요청 site key를 non-empty 문자열로 정규화한다.
     */
    private function currentSiteKey(): ?string
    {
        $siteKey = trim((string) XeSite::getCurrentSiteKey());

        return filled($siteKey) ? $siteKey : null;
    }
}
