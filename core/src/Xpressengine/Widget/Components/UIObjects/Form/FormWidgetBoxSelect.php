<?php

/**
 * Class FormWidgetBoxSelect
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Components\UIObjects\Form;

use App\Facades\XeSite;
use App\UIObjects\Form\FormSelect;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Models\WidgetBox as WidgetBoxModel;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class FormWidgetBoxSelect
 *
 * 위젯 박스 선택용 셀렉트 UIObject.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Components\UIObjects\Form
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormWidgetBoxSelect extends FormSelect
{
    /**
     * 컴포넌트 id.
     */
    protected static string $id = 'uiobject/xpressengine@formWidgetBoxSelect';

    /**
     * FormWidgetBoxSelect 생성자.
     *
     * @param array<string, mixed> $args
     */
    public function __construct(
        private readonly WidgetBoxHandler $widgetBoxHandler,
        array $args = [],
    ) {
        $boxes = $args['widgetBoxes'] ?? null;
        $args['options'] = $this->mapOptionItems(
            $boxes instanceof EloquentCollection ? $this->filterWidgetBoxCollection($boxes) : $this->getAllWidgetBoxes(),
        );
        parent::__construct($args);
    }

    /**
     * 현재 사이트의 위젯 박스 목록을 조회한다.
     *
     * @return EloquentCollection<int, WidgetBoxModel>
     */
    private function getAllWidgetBoxes(): EloquentCollection
    {
        $widgetBoxes = $this->widgetBoxHandler
            ->query()
            ->where('site_key', XeSite::getCurrentSiteKey())
            ->orderByDesc('created_at')
            ->get();

        return $this->filterWidgetBoxCollection($widgetBoxes);
    }

    /**
     * 위젯 박스 컬렉션을 FormSelect 옵션 배열로 변환한다.
     *
     * @param EloquentCollection<int, WidgetBoxModel> $widgetBoxes
     *
     * @return array<string, string|array<string, bool|string|null>>
     */
    private function mapOptionItems(EloquentCollection $widgetBoxes): array
    {
        $optionsItems = Arr::mapWithKeys(
            array: $widgetBoxes->all(),
            callback: static function (WidgetBoxModel $widgetBox) {
                return [
                    $widgetBox->getKey() => xe_trans((string) $widgetBox->getAttribute(WidgetBoxField::TITLE)),
                ];
            },
        );

        if (blank($optionsItems)) {
            $optionsItems[] = $this->createEmptyOptionItem();
        } else {
            array_unshift($optionsItems, $this->createBlankOptionItem());
        }

        return $optionsItems;
    }

    /**
     * Eloquent query나 외부 인자에서 넘어온 컬렉션을 WidgetBoxModel 컬렉션으로 좁힌다.
     *
     * @param EloquentCollection<int, Model> $widgetBoxes
     *
     * @return EloquentCollection<int, WidgetBoxModel>
     */
    private function filterWidgetBoxCollection(EloquentCollection $widgetBoxes): EloquentCollection
    {
        $filteredWidgetBoxes = new EloquentCollection;
        $site = trim((string) XeSite::getCurrentSiteKey());

        foreach ($widgetBoxes as $widgetBox) {
            if (! $widgetBox instanceof WidgetBoxModel || $site === '' || $widgetBox->getSiteKey() !== $site) {
                continue;
            }

            $filteredWidgetBoxes->add($widgetBox);
        }

        return $filteredWidgetBoxes;
    }

    /**
     * 위젯 박스가 없을 때 표시할 비활성 옵션을 만든다.
     *
     * @return array<string, bool|string>
     *
     * @noinspection PhpSameParameterValueInspection
     */
    private function createEmptyOptionItem(string $text = '위젯 박스가 없습니다.'): array
    {
        return [
            'disabled' => true,
            'text' => $text,
            'selected' => true,
        ];
    }

    /**
     * 초기 선택 상태를 위한 공백 옵션을 만든다.
     *
     * @return array<string, string|null>
     *
     * @noinspection PhpSameParameterValueInspection
     */
    private function createBlankOptionItem(string $text = '위젯 박스를 선택해주세요.'): array
    {
        return [
            'text' => $text,
            'value' => null,
        ];
    }
}
