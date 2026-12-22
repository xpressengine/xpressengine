<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class DownloadPluginsRequest extends FormRequest
{
    public function pluginSelections(): array
    {
        return $this->validated('plugin', []);
    }

    public function rules(): array
    {
        return [
            'plugin' => [
                'sometimes',
                'array',
            ],
            'plugin.*' => [
                'array',
            ],
            'plugin.*.update' => [
                'sometimes',
                'boolean',
            ],
            'plugin.*.version' => [
                'nullable',
                'string',
            ],
        ];
    }
}
