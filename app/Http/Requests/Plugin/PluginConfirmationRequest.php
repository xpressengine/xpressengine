<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class PluginConfirmationRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'pluginId' => [
                'required',
                'string',
                'regex:/\A[^,\s]+(?:,[^,\s]+)*\z/',
            ],
        ];
    }

    public function pluginIds(): array
    {
        return explode(',', $this->validated('pluginId'));
    }
}
