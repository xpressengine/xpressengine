<?php

/**
 * Class WidgetFormRequest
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
 * Class WidgetFormRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetFormRequest extends FormRequest
{
    public function widgetId(): string
    {
        return $this->validated('widget');
    }

    public function skinId(): ?string
    {
        return $this->validated('skin');
    }

    public function skinOnly(): bool
    {
        return (bool) $this->validated('skin_only', false);
    }

    public function code(): ?string
    {
        return $this->validated('code');
    }

    public function rules(): array
    {
        return [
            'widget' => [
                'required',
                'string',
            ],
            'skin_only' => [
                'sometimes',
                'boolean',
            ],
            'skin' => [
                'required_if:skin_only,1',
                'nullable',
                'string',
            ],
            'code' => [
                'nullable',
                'string',
            ],
        ];
    }
}
