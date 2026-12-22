<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateThemeFileRequest extends FormRequest
{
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
