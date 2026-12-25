<?php

/**
 * Class ConfirmMailRequest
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
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\Exceptions\PendingEmailNotExistsException;

/**
 * Class ConfirmMailRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfirmMailRequest extends FormRequest
{
    public function code(): int|string
    {
        return $this->validated('code');
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                is_int($this->input('code')) ? 'integer' : 'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->user()->getPendingEmail() === null) {
            throw new PendingEmailNotExistsException();
        }

        $exception = new InvalidArgumentHttpException();
        $exception->setMessage(
            xe_trans('xe::invalidConfirmationCodeCheckAndRetry'),
        );

        throw $exception;
    }
}
