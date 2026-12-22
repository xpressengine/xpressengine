<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class SaveMenuRequest extends FormRequest
{
    public function desktopTheme(): mixed
    {
        return $this->validated('theme_desktop');
    }

    public function mobileTheme(): mixed
    {
        return $this->validated('theme_mobile');
    }

    public function menuTitle(): mixed
    {
        return $this->validated('menuTitle');
    }

    public function description(): mixed
    {
        return $this->input('menuDescription');
    }

    public function siteKey(): mixed
    {
        return $this->input('siteKey');
    }

    public function rules(): array
    {
        return [
            'menuTitle' => [
                'required',
            ],
            'theme_desktop' => [
                'required',
            ],
            'theme_mobile' => [
                'required',
            ],
        ];
    }
}
