<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

final class CategoryChildrenRequest extends CategoryItemRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'id' => [
                'nullable',
                'integer',
            ],
        ];
    }
}
