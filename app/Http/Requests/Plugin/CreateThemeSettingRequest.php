<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class CreateThemeSettingRequest extends FormRequest
{
    public function themeComponentId(): string
    {
        return $this->validated('theme');
    }

    public function title(): string
    {
        return (string) $this->validated('title');
    }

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
