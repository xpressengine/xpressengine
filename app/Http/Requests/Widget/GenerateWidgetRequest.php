<?php

/**
 * Class GenerateWidgetRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Consts\WidgetXml;

/**
 * Class GenerateWidgetRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GenerateWidgetRequest extends FormRequest
{
    public function widgetId(): string
    {
        return $this->validated(WidgetXml::ATTRIBUTE_PREFIX.WidgetAttribute::ID);
    }

    public function rules(): array
    {
        return [
            WidgetXml::ATTRIBUTE_PREFIX.WidgetAttribute::ID => [
                'required',
                'string',
            ],
        ];
    }
}
