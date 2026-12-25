<?php

/**
 * Class WidgetSection
 *
 * @category    Sections
 * @package     Xpressengine\Widget\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\HttpSections;

use App\Facades\XeWidget;
use App\Http\Sections\Section;
use Illuminate\Support\Facades\View;
use RuntimeException;

/**
 * Class WidgetSection
 *
 * Widget 목록 section view를 위젯 도메인 경계에서 구성한다.
 *
 * Controller는 section 인스턴스만 조립하고,
 * 실제 widget 목록 조회와 view payload 구성은 이 클래스가 담당한다.
 *
 * @category    Sections
 * @package     Xpressengine\Widget\HttpSections
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetSection extends Section
{
    /**
     * Widget 목록 section이 렌더링할 view path다.
     */
    private const string WIDGET_LIST_VIEW = 'widget.list';

    /**
     * Widget 설정 UI가 값을 삽입할 대상 element id다.
     */
    protected string $targetId;

    /**
     * section view에서 사용할 대상 element id를 보관한다.
     */
    public function __construct(string $targetId)
    {
        $this->targetId = $targetId;
    }

    /**
     * 등록된 widget 목록과 target id를 widget list view에 전달한다.
     *
     * @throws RuntimeException XeWidget facade root가 설정되지 않은 경우
     */
    public function render(): string
    {
        $viewData = [
            'widgets' => XeWidget::getAll(),
            'targetId' => $this->targetId,
        ];

        return View::make(self::WIDGET_LIST_VIEW, $viewData)->render();
    }
}
