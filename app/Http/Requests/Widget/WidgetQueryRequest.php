<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;

final class WidgetQueryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'widget' => [
                'required',
                'string',
            ],
        ];
    }
}
