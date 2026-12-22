<?php

/**
 * Class PermissionSection
 *
 * @category    Permission
 * @package     Xpressengine\Permission\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace Xpressengine\Permission\HttpSections;

use App\Http\Sections\Section;
use Illuminate\Support\Facades\View;
use Xpressengine\Keygen\Keygen;

/**
 * 권한 설정 화면을 구성하는 Section이다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class PermissionSection extends Section
{
    /**
     * 권한 UI 빌딩에 필요한 입력값을 주입받는다.
     */
    public function __construct(
        private readonly array $permissionArguments,
        private readonly array $labels = [],
        public ?string $actionPath = null,
        public ?string $viewPath = null,
        public bool $isAbleAccordion = false,
    ) {
    }

     /**
      * 권한 설정 edit view를 렌더링한다.
      *
      * 기본적으로 permission.edit view를 사용하고, 액션/뷰 경로와 라벨 정보를 주입한다.
      */
    public function render(): string
    {
        /** @var Keygen $keyGen */
        $keyGen = app(Keygen::class);

        $viewData = [
            'permissionArguments' => $this->permissionArguments,
            'labels' => $this->labels,
            'actionPath' => $this->actionPath,
            'isAbleAccordion' => $this->isAbleAccordion,
            'accordionId' => $keyGen->generate(),
        ];

        return View::make($this->getViewPath(), $viewData)->render();
    }

    /**
     * 액션 경로를 초기화해 기본 동작 경로 의존성을 제거한다.
     *
     * @return self
     */
    public function unsetActionPath(): self
    {
        $this->actionPath = null;

        return $this;
    }

    /**
     * 액션 경로를 지정해 섹션이 제출할 대상 URL을 변경한다.
     *
     * @param string $actionPath 폼 또는 링크의 action 경로
     * @return self
     */
    public function setActionPath(string $actionPath): self
    {
        $this->actionPath = $actionPath;

        return $this;
    }

    /**
     * 뷰 경로를 지정해 렌더링 대상 블레이드를 교체한다.
     *
     * @param string $viewPath blade view path
     * @return self
     */
    public function setViewPath(string $viewPath): self
    {
        $this->viewPath = $viewPath;

        return $this;
    }

    /**
     * 뷰 경로를 기본값으로 되돌린다.
     *
     * @return self
     */
    public function unsetViewPath(): self
    {
        $this->viewPath = null;

        return $this;
    }

    /**
     * 아코디언 UI를 활성화해 다단 섹션을 접었다 펼칠 수 있게 한다.
     *
     * @return self
     */
    public function enableAccordion(): self
    {
        $this->isAbleAccordion = true;

        return $this;
    }

    /**
     * 아코디언 UI를 비활성화해 고정 노출 형태로 동작시킨다.
     *
     * @return self
     */
    public function disableAccordion(): self
    {
        $this->isAbleAccordion = false;

        return $this;
    }

     /**
      * 렌더링에 사용할 view path를 계산한다.
      * 지정되지 않은 경우 기본값('permission.edit')을 반환한다.
      */
    private function getViewPath(): string
    {
        return $this->viewPath ?? 'permission.edit';
    }
}
