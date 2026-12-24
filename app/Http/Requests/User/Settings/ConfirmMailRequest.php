<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;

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
