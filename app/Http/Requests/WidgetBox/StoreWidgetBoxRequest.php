<?php

/**
 * Class StoreWidgetBoxRequest
 *
 * @category    Http
 * @package     App\Http\Requests\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\WidgetBox;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Widget\Consts\WidgetBoxField;

/**
 * Class StoreWidgetBoxRequest
 *
 * @category    Http
 * @package     App\Http\Requests\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StoreWidgetBoxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function failedAuthorization(): never
    {
        throw new AccessDeniedHttpException();
    }

    public function rules(): array
    {
        return [
            WidgetBoxField::ID => [
                'required',
            ],
            WidgetBoxField::TITLE => [
                'required',
            ],
        ];
    }
}
