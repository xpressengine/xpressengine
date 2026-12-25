<?php

/**
 * Class TypeSelect
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Menu;

use App\Facades\XeFrontend;
use Illuminate\Support\Arr;
use Throwable;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\UIObject\AbstractUIObject;

/**
 * Class TypeSelect
 *
 * 메뉴 타입 목록을 카드형 UI로 렌더링한다.
 *
 * - 메뉴 모듈 타입 목록을 조회해 뷰에 전달한다.
 * - 선택 타입 기본값을 정규화해 selectedTypeId로 반영한다.
 * - Type 선택 UI에 필요한 정적 자산 로딩만 담당한다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TypeSelect extends AbstractUIObject
{
    /**
     * 기본 메뉴 타입 id.
     */
    private const string DEFAULT_SELECTED_ID = 'xpressengine@directLink';

    /**
     * UIObject 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@typeSelect';

    /**
     * 뷰 식별자.
     */
    protected string $view = 'uiobjects.menu.typeSelect';

    /**
     * 타입 목록.
     *
     * @var array<int|string, array<string, mixed>|string>
     */
    private array $types = [];

    /**
     * 선택한 타입 id.
     */
    private string $selectedTypeId = '';

    /**
     * 원본 args를 저장하고 렌더링에 필요한 상태를 미리 준비한다.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        private readonly MenuHandler $menuHandler,
        array $args = [],
    ) {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * TypeSelect UIObject 렌더링 문자열을 반환한다.
     *
     * @throws Throwable
     */
    public function render(): string
    {
        $this->template = view(
            $this->view,
            [
                'types' => $this->types,
                'selectedTypeId' => $this->selectedTypeId,
            ],
        )->render();

        $this->loadFiles();

        return parent::render();
    }

    /**
     * 타입 선택 페이지에서 필요한 css/js를 로드한다.
     */
    protected function loadFiles(): void
    {
        XeFrontend::css('assets/core/theme/theme-select.css')->load();
        XeFrontend::js('assets/core/common/js/form.js')->load();
    }

    /**
     * MenuType 인스턴스를 생성하기 위한 상태를 준비한다.
     *
     * @param array<string, mixed> $args
     */
    private function initializeProperties(array $args): void
    {
        $this->types = $this->menuHandler->getModuleHandler()->getAllModuleInfo();

        $this->selectedTypeId = (string) Arr::get(
            $args,
            key: 'selectedType',
            default: self::DEFAULT_SELECTED_ID,
        );
    }
}
