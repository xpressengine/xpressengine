<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;

final class WidgetQueryRequest extends FormRequest
{
    public function widgetId(): string
    {
        return $this->validated('widget');
    }

    public function code(): mixed
    {
        return $this->query('code');
    }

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
