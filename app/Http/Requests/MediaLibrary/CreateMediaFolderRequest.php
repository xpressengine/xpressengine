<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

final class CreateMediaFolderRequest extends FormRequest
{
    public function parentId(): string
    {
        return (string) $this->validated('parent_id', '');
    }

    public function folderName(): string
    {
        return $this->validated('name');
    }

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
