<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

final class UpdateCategoryItemRequest extends CategoryItemRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
            ],
            'word' => [
                'required',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'ordering' => [
                'nullable',
                'integer',
            ],
            'site_key' => [
                'nullable',
                'string',
            ],
        ];
    }
}
