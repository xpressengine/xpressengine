<?php

declare(strict_types=1);

namespace App\Http\Requests\Widget;

use Illuminate\Foundation\Http\FormRequest;

final class SetupWidgetRequest extends FormRequest
{
    public function code(): string
    {
        return $this->validated('code');
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
            ],
        ];
    }
}
