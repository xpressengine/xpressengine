<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegistrationLoginIdRequest extends FormRequest
{
    public function loginId(): string
    {
        return $this->validated('login_id');
    }

    public function rules(): array
    {
        return [
            'login_id' => [
                'required',
                'string',
            ],
        ];
    }

    public function availabilityError(): ?string
    {
        $validator = validator(
            $this->validated(),
            [
                'login_id' => [
                    'login_id',
                    Rule::unique('user', 'login_id'),
                ],
            ],
            [],
            [
                'login_id' => xe_trans('xe::loginId'),
            ],
        );

        return $validator->fails() ? $validator->errors()->first('login_id') : null;
    }
}
