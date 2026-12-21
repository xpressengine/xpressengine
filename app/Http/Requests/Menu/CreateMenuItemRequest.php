<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

final class CreateMenuItemRequest extends MenuItemFormRequest
{
    public function parentId(): mixed
    {
        return $this->query('parent');
    }

    public function selectedType(): mixed
    {
        return $this->validated('selectType');
    }

    public function rules(): array
    {
        return [
            'selectType' => [
                'required',
            ],
        ];
    }
}
