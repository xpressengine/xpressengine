<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateThemeFileRequest extends FormRequest
{
    public function themeId(): string
    {
        return $this->validated('theme');
    }

    public function fileName(): string
    {
        return $this->validated('file');
    }

    public function reset(): ?string
    {
        return $this->validated('reset');
    }

    public function content(): ?string
    {
        return $this->validated('content');
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
            ],
            'file' => [
                'required',
                'string',
            ],
            'reset' => [
                'nullable',
                'string',
            ],
            'content' => [
                'nullable',
                'string',
            ],
        ];
    }
}
