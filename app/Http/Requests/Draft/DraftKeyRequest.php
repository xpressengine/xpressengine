<?php

declare(strict_types=1);

namespace App\Http\Requests\Draft;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

final class DraftKeyRequest extends FormRequest
{
    public function draftKey(): ?string
    {
        return $this->validated('key');
    }

    public function rules(): array
    {
        if (Auth::guest()) {
            return [];
        }

        return [
            'key' => [
                'required',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return $this->isMethod('GET') ? $this->query() : $this->input();
    }
}
