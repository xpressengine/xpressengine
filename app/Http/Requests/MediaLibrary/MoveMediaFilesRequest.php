<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Support\Arr;

final class MoveMediaFilesRequest extends MediaAdminRequest
{
    public function validationData(): array
    {
        return [
            'folder_id' => $this->input('folder_id'),
            'file_ids' => Arr::flatten(Arr::wrap($this->input('file_id', $this->input('file_ids')))),
        ];
    }

    public function rules(): array
    {
        return [
            'folder_id' => [
                'nullable',
                'string',
            ],
            'file_ids' => [
                'required',
                'array',
            ],
            'file_ids.*' => [
                'required',
                'string',
            ],
        ];
    }
}
