<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

final class InstallPluginRequest extends FormRequest
{
    public const string PLUGIN_ID_PATTERN = '/\A[a-z0-9][a-z0-9._-]*\z/i';

    public function pluginIds(): array
    {
        return $this->validated('pluginId');
    }

    public function rules(): array
    {
        return [
            'pluginId' => [
                'required',
                'array',
            ],
            'pluginId.*' => [
                'required',
                'string',
                'distinct',
                'regex:'.self::PLUGIN_ID_PATTERN,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pluginId.required' => xe_trans('xe::noPluginsSelected'),
        ];
    }
}
