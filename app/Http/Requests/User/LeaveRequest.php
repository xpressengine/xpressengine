<?php

/**
 * Class LeaveRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentException;

/**
 * Class LeaveRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LeaveRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'confirm_leave' => [
                'required',
                'string',
                'in:Y',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        $exception = new InvalidArgumentException();
        $exception->setMessage(xe_trans('xe::AgreementIsRequired'));

        throw $exception;
    }
}
