<?php

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Foundation\Http\FormRequest;

final class LanguageKeywordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'term' => [
                'nullable',
                'string',
            ],
        ];
    }
}
