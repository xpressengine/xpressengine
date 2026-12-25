<?php

/**
 * Class WidgetBoxHandler
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget;

use App\Facades\XeSite;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Widget\Actions\WidgetBoxAction;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Exceptions\IDAlreadyExistsException;
use Xpressengine\Widget\Exceptions\IDNotFoundException;
use Xpressengine\Widget\Exceptions\InvalidIDException;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Stores\WidgetBoxPresenterStore;

/**
 * Class WidgetBoxHandler
 *
 * WidgetBox aggregate의 저장과 presenter registry 접근을 조율한다.
 *
 * 생성/수정/삭제 저장 시나리오는 WidgetBoxAction 경계로 위임한다.
 * 조회와 query builder 접근은 이 handler에서 조율한다.
 * presenter 목록은 WidgetBoxPresenterStore를 통해 레지스트리 경계 뒤로 숨긴다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
readonly class WidgetBoxHandler
{
    /**
     * 저장 유스케이스(Action)와 presenter registry(Store)를 조합해 공개 API를 구성한다.
     */
    public function __construct(
        private WidgetBoxAction $widgetBoxAction,
        private WidgetBoxPresenterStore $presenterStore,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws IDAlreadyExistsException
     * @throws IDNotFoundException
     * @throws InvalidIDException
     */
    public function create(array $data, ?string $siteKey = null): WidgetBox
    {
        return $this->widgetBoxAction->create($data, $siteKey);
    }

    /**
     * @param array<string, mixed> $widgetBoxData
     *
     * @throws IDNotFoundException
     */
    public function update(WidgetBox|string $widgetBox, array $widgetBoxData = []): WidgetBox
    {
        return $this->widgetBoxAction->update($widgetBox, $widgetBoxData);
    }

    /**
     * WidgetBox 삭제와 권한 제거를 action 경계에서 함께 처리한다.
     *
     * @throws IDNotFoundException
     */
    public function delete(WidgetBox|string $widgetBox): void
    {
        $this->widgetBoxAction->delete($widgetBox);
    }

    /**
     * id 기반 WidgetBox 조회를 현재 site scope query 결과로 제한해 반환한다.
     */
    public function find(string $id): ?WidgetBox
    {
        if (($normalizedId = trim($id)) === '') {
            return null;
        }

        $widgetBox = $this->query()->find($normalizedId);

        return $widgetBox instanceof WidgetBox ? $widgetBox : null;
    }

    /**
     * WidgetBox presenter registry에 편집 UI 선택지를 추가한다.
     *
     * @param class-string<PresenterInterface> $presenterClass
     */
    public function addPresenter(string $presenterClass): void
    {
        $this->presenterStore->pushPresenter($presenterClass);
    }

    /**
     * @return array<int, class-string<PresenterInterface>>
     *
     * 편집 UI에서 노출할 presenter class 목록을 registry 순서대로 반환한다.
     */
    public function getPresenters(): array
    {
        return $this->presenterStore->resolvePresenters();
    }

    /**
     * WidgetBox 조회 builder를 현재 site scope와 함께 반환한다.
     *
     * @noinspection PhpParamsInspection
     */
    public function query(): Builder
    {
        return $this->applyCurrentSiteScope(
            WidgetBox::query(),
        );
    }

    /**
     * WidgetBox 조회 builder에 현재 site_key 조건을 적용한다.
     */
    private function applyCurrentSiteScope(Builder $query): Builder
    {
        $query->where(
            WidgetBoxField::SITE_KEY,
            $this->currentSiteKey(),
        );

        return $query;
    }

    /**
     * 현재 요청 site_key를 WidgetBox 조회 scope에 사용할 문자열로 정규화한다.
     *
     * @noinspection PhpCastIsUnnecessaryInspection
     */
    private function currentSiteKey(): string
    {
        return trim(
            (string) XeSite::getCurrentSiteKey(),
        );
    }
}
