<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class MakePluginRequest extends FormRequest
{
    public function pluginName(): string|int|float
    {
        return $this->validated('name');
    }

    public function vendorName(): string|int|float
    {
        return $this->validated('vendor');
    }

    public function pluginNamespace(): mixed
    {
        return $this->input('namespace');
    }

    public function title(): mixed
    {
        return $this->input('title');
    }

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
