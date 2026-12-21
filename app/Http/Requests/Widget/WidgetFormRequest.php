<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;

final class WidgetFormRequest extends FormRequest
{
    public function widgetId(): string
    {
        return $this->validated('widget');
    }

    public function skinId(): ?string
    {
        return $this->validated('skin');
    }

    public function code(): ?string
    {
        return $this->validated('code');
    }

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
