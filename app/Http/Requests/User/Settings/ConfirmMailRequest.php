<?php

/**
 * Class ConfirmMailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

/**
 * Class ConfirmMailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfirmMailRequest extends FormRequest
{
    public function pendingEmailId(): int|string
    {
        return $this->validated('id');
    }

    public function rules(): array
    {
        return [
            'id' => [
                'required',
                is_int($this->input('id')) ? 'integer' : 'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        $exception = new InvalidArgumentHttpException();

        $exception->setMessage(
            xe_trans('xe::EmailNotExistOrAlreadyConfirmed'),
        );

        throw $exception;
    }
}
