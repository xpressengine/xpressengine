<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class InstalledListingRequest extends FormRequest
{
    public function component(): ?string
    {
        return $this->validated('component');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                'in:activated,deactivated',
            ],
            'query' => [
                'nullable',
                'string',
            ],
            'component' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function filters(): array
    {
        return [
            'status' => $this->validated('status'),
            'keyword' => $this->validated('query'),
        ];
    }
}
