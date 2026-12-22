<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class MoveMenuItemRequest extends FormRequest
{
    public function ordering(): int|string|float|true
    {
        return $this->validated('ordering');
    }

    public function itemId(): string
    {
        return $this->validated('itemId');
    }

    public function parentId(): string
    {
        return $this->validated('parent');
    }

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
