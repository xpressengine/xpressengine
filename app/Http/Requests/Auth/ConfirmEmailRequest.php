<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmEmailRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
            ],
            'code' => [
                'required',
            ],
        ];
    }
}
