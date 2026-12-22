<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateMediaFileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
            ],
            'caption' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'alt_text' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}
