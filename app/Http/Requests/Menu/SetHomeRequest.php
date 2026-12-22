<?php

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

final class SetHomeRequest extends FormRequest
{
    public function itemId(): string
    {
        return $this->validated('itemId');
    }

    public function rules(): array
    {
        return [
            'itemId' => [
                'required',
            ],
        ];
    }
}
