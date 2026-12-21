<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;

final class MediaLibraryIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'folder_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'index_mode' => [
                'sometimes',
                'integer',
            ],
            'keyword' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'target' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(MediaLibraryFileBuilder::SEARCHABLE_COLUMNS),
            ],
        ];
    }
}
