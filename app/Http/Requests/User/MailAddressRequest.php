<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentException;

final class MailAddressRequest extends FormRequest
{
    public function address(): ?string
    {
        return $this->validated('address');
    }

    public function rules(): array
    {
        return [
            'address' => [
                'nullable',
                'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        $exception = new InvalidArgumentException();
        $exception->setMessage(xe_trans('xe::emailNotFound'));

        throw $exception;
    }
}
