<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\File\File;

final class UploadPluginRequest extends FormRequest
{
    public function pluginArchive(): File
    {
        return $this->validated('plugin');
    }

    public function rules(): array
    {
        return [
            'plugin' => [
                'required',
                'file',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(redirect()->back());
    }
}
