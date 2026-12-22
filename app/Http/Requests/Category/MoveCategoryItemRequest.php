<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

final class MoveCategoryItemRequest extends CategoryItemRequest
{
    public function parentId(): int|string|float|bool|null
    {
        return $this->validated('parent_id');
    }

    public function ordering(): int|string|float|bool|null
    {
        return $this->validated('ordering', 0);
    }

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
