<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

final class MoveCategoryItemRequest extends CategoryItemRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
            ],
            'parent_id' => [
                'nullable',
                'integer',
            ],
            'ordering' => [
                'nullable',
                'integer',
            ],
        ];
    }
}
