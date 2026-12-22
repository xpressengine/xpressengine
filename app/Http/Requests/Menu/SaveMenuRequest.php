<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class SaveMenuRequest extends FormRequest
{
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
