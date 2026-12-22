<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

final class DestroyCategoryItemRequest extends CategoryItemRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
            ],
        ];
    }
}
