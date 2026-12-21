<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class StoreListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'order_key' => [
                'nullable',
                'in:1,2,3,4,5',
            ],
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
