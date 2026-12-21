<?php

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class UploadPluginRequest extends FormRequest
{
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
