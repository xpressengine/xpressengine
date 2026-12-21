<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class CreateMenuItemRequest extends FormRequest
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
