<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;

final class WidgetFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'widget' => [
                'required',
                'string',
            ],
            'skin' => [
                'nullable',
                'string',
            ],
            'code' => [
                'nullable',
                'string',
            ],
        ];
    }
}
