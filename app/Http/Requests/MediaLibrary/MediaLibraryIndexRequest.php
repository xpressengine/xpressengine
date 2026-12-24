<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;

final class MediaLibraryIndexRequest extends FormRequest
{
    public function folderId(): string
    {
        return (string) $this->query('folder_id', '');
    }

    public function indexMode(): int
    {
        return (int) $this->validated('index_mode', MediaLibraryIndexMode::USER);
    }

    public function keyword(): string
    {
        return (string) $this->validated('keyword', '');
    }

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
