<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PluginSelectionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pluginId.*' => [
                'required',
                'string',
                'distinct',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $pluginIds = $this->input('pluginId');

        if (! is_array($pluginIds) || ! $pluginIds) {
            throw new HttpException(422, xe_trans('xe::noPluginsSelected'));
        }
    }
}
