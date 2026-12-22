<?php

declare(strict_types=1);

namespace App\Http\Requests\FieldType;

use Illuminate\Foundation\Http\FormRequest;

final class StoreCategoryRequest extends FormRequest
{
    public function categoryName(): mixed
    {
        return $this->validated('categoryName');
    }

    public function rules(): array
    {
        return [
            'categoryName' => [
                'required',
            ],
        ];
    }
}
