<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

final class CategoryItemChildrenRequest extends FormRequest
{
    public function language(): ?string
    {
        return $this->validated('lang');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'lang' => [
                'nullable',
                'string',
            ],
        ];
    }
}
