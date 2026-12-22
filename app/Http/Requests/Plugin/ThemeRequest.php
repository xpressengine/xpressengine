<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class ThemeRequest extends FormRequest
{
    public function themeConfigId(): string
    {
        return (string) $this->validated('theme');
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'required',
            ],
        ];
    }
}
