<?php

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

final class EditorMentionRequest extends FormRequest
{
    public function keyword(): string
    {
        return (string) $this->validated('string');
    }

    public function rules(): array
    {
        return [
            'string' => [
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
