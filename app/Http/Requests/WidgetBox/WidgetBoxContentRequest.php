<?php

/**
 * Class WidgetBoxContentRequest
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

use App\Http\Requests\XeFormRequest;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Widget\Consts\WidgetBoxField;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetBoxContentRequest
 *
 * @category    Http
 * @package     App\Http\Requests\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxContentRequest extends XeFormRequest
{
    public function options(): mixed
    {
        return $this->input(WidgetBoxField::OPTIONS, []);
    }

    public function presenter(): mixed
    {
        return $this->validated(WidgetBoxField::PRESENTER);
    }

    public function content(): mixed
    {
        return json_dec($this->originalRequest->originInput('data'), true);
    }

    public function authorize(WidgetBoxHandler $handler): bool
    {
        $box = $handler->find((string) $this->route('id'));

        return $box !== null && Gate::allows(WidgetBoxPolicy::EDIT, $box);
    }

    protected function failedAuthorization(): never
    {
        throw new AccessDeniedHttpException();
    }

    public function rules(): array
    {
        return [
            'data' => [
                'required',
            ],
            WidgetBoxField::PRESENTER => [
                'required',
            ],
        ];
    }
}
