<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRegisterSettingsRequest extends FormRequest
{
    public function minimumPasswordLength(): int|float|string
    {
        return $this->validated('password_rules.min');
    }

    public function rules(): array
    {
        return [
            'password_rules.min' => [
                'required',
                'numeric',
                'min:4',
            ],
        ];
    }
}
