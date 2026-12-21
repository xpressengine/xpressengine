<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class EditLegacyThemeFileRequest extends FormRequest
{
    public function validationData(): array
    {
        return [
            'theme' => $this->input('theme'),
            'file' => $this->query('file'),
        ];
    }

    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
            ],
            'file' => [
                'nullable',
                'string',
            ],
        ];
    }
}
