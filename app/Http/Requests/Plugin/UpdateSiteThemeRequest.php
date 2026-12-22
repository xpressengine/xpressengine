<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateSiteThemeRequest extends FormRequest
{
    public function desktopThemeId(): ?string
    {
        return $this->validated('theme_desktop');
    }

    public function mobileThemeId(): ?string
    {
        return $this->validated('theme_mobile');
    }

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
