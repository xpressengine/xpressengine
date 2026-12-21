<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateMediaSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'max_size' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'disallow_extensions' => [
                'nullable',
                'string',
            ],
        ];

        foreach (['s', 'm', 'l', 'max'] as $size) {
            foreach (['width', 'height'] as $axis) {
                $rules["dimensions_{$size}_{$axis}"] = [
                    'nullable',
                    'integer',
                    'min:0',
                ];
            }
        }

        return $rules;
    }
}
