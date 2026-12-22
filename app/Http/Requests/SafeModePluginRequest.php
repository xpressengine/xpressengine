<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SafeModePluginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'plugin_id' => [
                'required',
                'string',
            ],
        ];
    }
}
