<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ShowAdminAuthRequest extends FormRequest
{
    public function redirectUrl(string $default): ?string
    {
        return $this->query('redirectUrl', $default);
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'redirectUrl' => [
                'nullable',
                'string',
            ],
        ];
    }
}
