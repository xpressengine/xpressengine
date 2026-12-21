<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

final class CreateMediaFolderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'name' => [
                'required',
                'string',
            ],
        ];
    }
}
