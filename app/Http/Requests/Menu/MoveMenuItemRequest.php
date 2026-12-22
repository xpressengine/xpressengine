<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class MoveMenuItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'itemId' => [
                'required',
                'string',
            ],
            'parent' => [
                'required',
                'string',
            ],
            'ordering' => [
                'required',
                'integer',
            ],
        ];
    }
}
