<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

final class StoreCategoryItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'word' => [
                'required',
                'string',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'parent_id' => [
                'nullable',
                'integer',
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
