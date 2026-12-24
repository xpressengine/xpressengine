<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentException;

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
