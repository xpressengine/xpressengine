<?php

/**
 * Class MediaFileUploadRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\MediaLibrary\Rules\MediaLibraryFileUploadRule;
use Xpressengine\Storage\Rules\StorageFileUploadRule;

/**
 * Class MediaFileUploadRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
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
        if ($this->headers->has('Content-Range') || $this->headers->has('X-XE-Upload-Id') || $this->headers->has('X-XE-Upload-Cancel')) {
            abort_unless($this->routeIs('media_library.upload') && $this->headers->has('X-XE-Upload-Id'), 422);

            if ($this->headers->has('X-XE-Upload-Cancel')) {
                abort_if($this->headers->has('Content-Range') || $this->hasFile('file'), 422);

                return [];
            }
            abort_unless($this->headers->has('Content-Range'), 422);

            return ['file' => ['required', 'file', 'max:1024']];
        }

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
