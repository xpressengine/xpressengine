<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class PluginItemsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'q' => [
                'nullable',
                'string',
            ],
            'author' => [
                'nullable',
                'string',
            ],
            'tag' => [
                'nullable',
                'string',
            ],
            'filter' => [
                'nullable',
                'string',
            ],
        ];
    }
}
