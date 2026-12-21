<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class MakePluginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'alpha_dash',
            ],
            'vendor' => [
                'required',
                'alpha_dash',
            ],
        ];
    }
}
