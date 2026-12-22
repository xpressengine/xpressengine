<?php

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Foundation\Http\FormRequest;

final class LanguageKeysRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'keys' => [
                'array',
            ],
            'keys.*' => [
                'required',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        $keys = $this->input('keys');

        return ['keys' => is_array($keys) ? $keys : [$keys]];
    }
}
