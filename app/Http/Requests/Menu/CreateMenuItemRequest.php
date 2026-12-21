<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

final class CreateMenuItemRequest extends MenuItemFormRequest
{
    public function rules(): array
    {
        return [
            'selectType' => [
                'required',
            ],
        ];
    }
}
