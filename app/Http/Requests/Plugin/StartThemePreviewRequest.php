<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class StartThemePreviewRequest extends FormRequest
{
    public function themeConfigId(): string
    {
        return $this->validated('configId');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'configId' => [
                'required',
                'string',
            ],
        ];
    }
}
