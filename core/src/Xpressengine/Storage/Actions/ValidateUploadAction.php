<?php

/**
 * Class ValidateUploadAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Actions;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Exceptions\InvalidFileException;
use Xpressengine\Storage\Support\MimeFilter;

/**
 * Class ValidateUploadAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ValidateUploadAction
{
    private const string INVALID_STATE_ERROR_MESSAGE = 'The uploaded file upload failed.';

    private const string INVALID_ORIGINAL_NAME_MESSAGE = 'The uploaded file name is not allowed.';

    private const string INVALID_MIME_TYPE_MESSAGE = 'The extension seems to be wrong.';

    public function __construct(
        private MimeFilter $mimeFilter,
    ) {
    }

    public function validate(
        UploadedFile $uploadedFile,
        bool $forceUpload = false,
        ?string $mimeFilterType = null,
    ): ?array {
        return ($forceUpload ? null : $this->validateUploadedFileState($uploadedFile))
            ?? $this->validateOriginalFilename($uploadedFile)
            ?? $this->validateMimeType($uploadedFile, $mimeFilterType);
    }

    public function validateUploadedFileState(UploadedFile $uploadedFile): ?array
    {
        if ($uploadedFile->isValid() === true) {
            return null;
        }

        return $this->validationFailure(
            uploadedFile: $uploadedFile,
            detail: $this->getUploadedFileError($uploadedFile),
        );
    }

    public function validateMimeType(UploadedFile $uploadedFile, ?string $mimeFilterType): ?array
    {
        if ($this->mimeFilter->isValid($uploadedFile, $mimeFilterType)) {
            return null;
        }

        return $this->validationFailure(
            uploadedFile: $uploadedFile,
            detail: self::INVALID_MIME_TYPE_MESSAGE,
        );
    }

    public function validateOriginalFilename(UploadedFile $uploadedFile): ?array
    {
        $originalFilename = $uploadedFile->getClientOriginalName();

        if (! $this->mimeFilter->blocksFilename($originalFilename)) {
            return null;
        }

        return $this->validationFailure(
            uploadedFile: $uploadedFile,
            detail: self::INVALID_ORIGINAL_NAME_MESSAGE,
        );
    }

    public function assertStorable(string $filename, string $mime): void
    {
        if ($this->mimeFilter->blocksFilename($filename, $mime)) {
            throw new InvalidFileException([
                'name' => e($filename),
                'detail' => 'The stored file name or MIME type is not allowed.',
            ]);
        }
    }

    private function getUploadedFileError(UploadedFile $uploadedFile): string
    {
        $errorMessage = $uploadedFile->getErrorMessage();

        if ($errorMessage !== '') {
            return $errorMessage;
        }

        return self::INVALID_STATE_ERROR_MESSAGE;
    }

    private function makeSafeOriginalFilename(UploadedFile $uploadedFile): string
    {
        return e($uploadedFile->getClientOriginalName());
    }

    private function validationFailure(UploadedFile $uploadedFile, string $detail): array
    {
        return [
            'name' => $this->makeSafeOriginalFilename($uploadedFile),
            'detail' => $detail,
        ];
    }
}
