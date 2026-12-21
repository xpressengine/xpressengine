<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RecoverOperationRequest extends FormRequest
{
    public function operationId(): string
    {
        return $this->validated('id');
    }

    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'string',
                'regex:/^[a-f0-9]{32}$/D',
            ],
        ];
    }
}
