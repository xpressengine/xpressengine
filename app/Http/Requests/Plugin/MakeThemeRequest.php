<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class MakeThemeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'plugin' => [
                'required',
            ],
            'name' => [
                'required',
                'alpha_dash',
            ],
        ];
    }
}
