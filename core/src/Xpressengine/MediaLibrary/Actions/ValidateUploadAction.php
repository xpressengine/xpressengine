<?php

/**
 * Class ValidateUploadAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Actions;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Xpressengine\MediaLibrary\Stores\MediaLibraryRuntimeConfigStore;

/**
 * Class ValidateUploadAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ValidateUploadAction
{
    public function __construct(
        private MediaLibraryRuntimeConfigStore $filesystemConfigStore,
    ) {
    }

    public function validate(UploadedFile $uploadFile): ?array
    {
        $uploadSizeFailure = $this->validateUploadSize($uploadFile);

        if ($uploadSizeFailure !== null) {
            return $uploadSizeFailure;
        }

        $extensionFailure = $this->validateDisallowedExtension($uploadFile);

        if ($extensionFailure !== null) {
            return $extensionFailure;
        }

        $extension = strtolower($uploadFile->getClientOriginalExtension());
        $allowed = $this->filesystemConfigStore->allowedMimeTypes($extension);

        if ($allowed !== [] && in_array($uploadFile->getMimeType(), $allowed, true)) {
            return null;
        }

        return [
            'statusCode' => HttpFoundationResponse::HTTP_NOT_ACCEPTABLE,
            'messageKey' => 'xe::msgInvalidUploadedFile',
            'parameters' => [],
        ];
    }

    private function validateUploadSize(UploadedFile $uploadFile): ?array
    {
        if (! $this->isUploadSizeExceeded($uploadFile)) {
            return null;
        }

        return [
            'statusCode' => HttpFoundationResponse::HTTP_REQUEST_ENTITY_TOO_LARGE,
            'messageKey' => 'xe::msgMaxFileSize',
            'parameters' => [
                'fileMaxSize' => $this->filesystemConfigStore->uploadMaxSize(),
                'uploadFileName' => $this->makeSafeUploadFileName($uploadFile),
            ],
        ];
    }

    private function validateDisallowedExtension(UploadedFile $uploadFile): ?array
    {
        $blockedExtensions = $this->filesystemConfigStore->blockedExtensions();

        if (! $this->isDisallowedExtension($uploadFile, $blockedExtensions)) {
            return null;
        }

        return [
            'statusCode' => HttpFoundationResponse::HTTP_NOT_ACCEPTABLE,
            'messageKey' => 'xe::msgImpossibleUploadingFiles',
            'parameters' => [
                'extensions' => $blockedExtensions,
                'uploadFileName' => $this->makeSafeUploadFileName($uploadFile),
            ],
        ];
    }

    private function isUploadSizeExceeded(UploadedFile $uploadFile): bool
    {
        $maxUploadSizeInMegabytes = $this->filesystemConfigStore->uploadMaxSize();

        if ($maxUploadSizeInMegabytes === null || $maxUploadSizeInMegabytes === '') {
            return false;
        }

        return $uploadFile->getSize() > $maxUploadSizeInMegabytes * 1_024 * 1_024;
    }

    private function isDisallowedExtension(UploadedFile $uploadFile, mixed $blockedExtensions): bool
    {
        $disallowExtensionList = array_map(
            'trim',
            explode(',', strtolower((string) $blockedExtensions)),
        );

        if (in_array('*', $disallowExtensionList, true)) {
            return true;
        }

        $uploadedExtension = strtolower($uploadFile->getClientOriginalExtension());

        return $uploadedExtension !== '' && in_array(
            $uploadedExtension,
            $disallowExtensionList,
            true,
        );
    }

    private function makeSafeUploadFileName(UploadedFile $uploadFile): string
    {
        return e($uploadFile->getClientOriginalName());
    }
}
