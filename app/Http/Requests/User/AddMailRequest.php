<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

final class AddMailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'address' => [
                'email',
                'required',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'address' => xe_trans('xe::email'),
        ];
    }
}
