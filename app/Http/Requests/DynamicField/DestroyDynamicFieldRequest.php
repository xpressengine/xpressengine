<?php

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use Illuminate\Foundation\Http\FormRequest;

final class DestroyDynamicFieldRequest extends FormRequest
{
    public function fieldId(): string
    {
        return $this->validated('id');
    }

    public function group(): string
    {
        return $this->validated('group');
    }

    public function databaseName(): ?string
    {
        return $this->validated('databaseName');
    }

    public function rules(): array
    {
        return [
            'group' => [
                'required',
                'string',
            ],
            'id' => [
                'required',
                'string',
            ],
            'databaseName' => [
                'nullable',
                'string',
            ],
        ];
    }
}
