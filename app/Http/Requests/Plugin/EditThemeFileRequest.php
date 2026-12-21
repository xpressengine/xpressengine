<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class EditThemeFileRequest extends FormRequest
{
    public function themeId(): ?string
    {
        return $this->validated('theme');
    }

    public function fileName(): ?string
    {
        return $this->validated('file');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'nullable',
                'string',
            ],
            'file' => [
                'nullable',
                'string',
            ],
        ];
    }
}
