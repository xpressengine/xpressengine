<?php

/**
 * Class WidgetQueryRequest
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

/**
 * Class WidgetQueryRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetQueryRequest extends FormRequest
{
    public function widgetId(): string
    {
        return $this->validated('widget');
    }

    public function code(): mixed
    {
        return $this->query('code');
    }

    public function rules(): array
    {
        return [
            'widget' => [
                'required',
                'string',
            ],
        ];
    }
}
