<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateSiteThemeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'theme_desktop' => [
                'present',
                'nullable',
                'string',
            ],
            'theme_mobile' => [
                'present',
                'nullable',
                'string',
            ],
        ];
    }
}
