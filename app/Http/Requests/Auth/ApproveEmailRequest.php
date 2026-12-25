<?php

/**
 * Class ApproveEmailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class ApproveEmailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ApproveEmailRequest extends FormRequest
{
    public function token(): string
    {
        return $this->validated('token');
    }

    public function code(): string
    {
        return $this->validated('code');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
            ],
            'code' => [
                'required',
                'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($validator->errors()->has('token')) {
            abort(400, xe_trans('xe::msgTokenIsInvalid'));
        }

        abort(403, xe_trans('xe::invalidConfirmationCode'));
    }
}
