<?php

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Foundation\Http\FormRequest;

final class LanguageIndexRequest extends FormRequest
{
    public function translationNamespace(): ?string
    {
        return $this->validated('namespace');
    }

    public function keyword(): ?string
    {
        return $this->validated('keyword');
    }

    public function rules(): array
    {
        return [
            'namespace' => [
                'nullable',
                'string',
            ],
            'keyword' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return $this->query();
    }
}
