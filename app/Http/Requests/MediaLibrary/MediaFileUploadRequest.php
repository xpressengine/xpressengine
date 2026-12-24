<?php

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\MediaLibrary\Rules\MediaLibraryFileUploadRule;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

final class MediaFileUploadRequest extends FormRequest
{
    public function uploadedFile(): UploadedFile
    {
        $file = $this->validated('file');

        if ($file instanceof UploadedFile) {
            return $file;
        }

        throw new HttpException(
            statusCode: Response::HTTP_BAD_REQUEST,
            message: xe_trans('xe::msgInvalidUploadedFile'),
        );
    }

    public function instanceId(): string
    {
        return (string) $this->input('instance_id', '');
    }

    public function folderId(): string
    {
        return (string) $this->input('folder_id', '');
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                StorageFileUploadRule::make(),
                MediaLibraryFileUploadRule::make(),
            ],
        ];
    }
}
