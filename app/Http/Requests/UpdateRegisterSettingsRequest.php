<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRegisterSettingsRequest extends FormRequest
{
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
