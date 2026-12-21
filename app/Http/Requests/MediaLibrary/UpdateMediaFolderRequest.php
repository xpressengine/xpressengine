<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

final class UpdateMediaFolderRequest extends MediaAdminRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
            ],
        ];
    }
}
