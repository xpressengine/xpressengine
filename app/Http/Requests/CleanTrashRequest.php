<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CleanTrashRequest extends FormRequest
{
    /**
     * @return array<array-key, string>
     */
    public function basketIds(): array
    {
        return $this->validated('ids');
    }

    public function redirectUrl(): ?string
    {
        return $this->validated('redirect');
    }

    public function rules(): array
    {
        return [
            'ids' => [
                'required',
                'array',
            ],
            'ids.*' => [
                'required',
                'string',
            ],
            'redirect' => [
                'nullable',
                'string',
            ],
        ];
    }
}
