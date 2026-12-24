<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\Exceptions\PendingEmailNotExistsException;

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
