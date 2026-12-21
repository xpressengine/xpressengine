<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class MakeSkinRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'plugin' => [
                'required',
            ],
            'name' => [
                'required',
                'alpha_dash',
            ],
            'target' => [
                'required',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('target') === '__direct') {
            $this->merge(['target' => $this->input('target_direct')]);
        }
    }
}
