<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class CreateThemeSettingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
            ],
            'title' => [
                'nullable',
                'string',
            ],
        ];
    }
}
