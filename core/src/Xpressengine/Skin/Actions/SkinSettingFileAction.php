<?php

/**
 * Class SkinSettingFileAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Actions;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Media\MediaManager;
use Xpressengine\Skin\Stores\SkinConfigStore;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage as FileStorage;

/**
 * Class SkinSettingFileAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinSettingFileAction
{
    private const string DELETE_FILE_MARKER = '__delete_file__';

    private const string CONFIG_ID_KEY = '_configId';

    public function __construct(
        private SkinConfigStore $skinConfigStore,
        private FileRepository $fileRepository,
        private FileStorage $fileStorage,
        private MediaManager $mediaManager,
    ) {
    }

    /**
     * $skinConfig must be the previously loaded, current-site configuration.
     */
    public function resolveFileReferences(array $skinConfig, array $skinSettingPayload): array
    {
        $configId = null;

        foreach ($skinSettingPayload as $key => $value) {
            if (! $value instanceof UploadedFile && $value !== self::DELETE_FILE_MARKER) {
                continue;
            }

            $configId ??= $this->resolveStorageConfigId($skinConfig, $skinSettingPayload);

            if ($value instanceof UploadedFile) {
                $skinSettingPayload[$key] = $this->storeUploadedSkinSettingFile(
                    $skinConfig,
                    (string) $key,
                    $value,
                    $configId,
                );
            } else {
                $this->deleteBoundSkinSettingFile($skinConfig, (string) $key);
                $skinSettingPayload[$key] = null;
            }
        }

        return $skinSettingPayload;
    }

    private function resolveStorageConfigId(array $skinConfig, array $payload): string
    {
        $configId = $this->normalizeStorageConfigId($skinConfig[self::CONFIG_ID_KEY] ?? null);

        if (
            array_key_exists(self::CONFIG_ID_KEY, $payload)
            && $this->normalizeStorageConfigId($payload[self::CONFIG_ID_KEY]) !== $configId
        ) {
            throw new InvalidArgumentException('Skin file changes require the stored configuration id.');
        }

        if ($configId === '') {
            throw new InvalidArgumentException('A stored skin configuration is required for file changes.');
        }

        return $configId;
    }

    private function storeUploadedSkinSettingFile(
        array $skinConfig,
        string $key,
        UploadedFile $uploadedFile,
        string $configId,
    ): array {
        $directory = rtrim($this->skinConfigStore->storagePath(), '/');
        $storedFile = $this->fileStorage->upload(
            $uploadedFile,
            $directory === '' ? $configId : $directory.'/'.$configId,
            disk: $this->skinConfigStore->storageDisk(),
        );
        $payload = [
            'id' => $storedFile->getKey(),
            'filename' => $storedFile->clientname,
        ];

        if ($this->mediaManager->is($storedFile)) {
            $payload['path'] = $this->mediaManager->make($storedFile)->url();
        }
        $this->deleteBoundSkinSettingFile($skinConfig, $key);

        return $payload;
    }

    private function deleteBoundSkinSettingFile(array $skinConfig, string $key): void
    {
        $reference = $skinConfig[$key] ?? null;
        $id = is_array($reference) ? ($reference['id'] ?? null) : null;

        if (
            (
                ! is_string($id)
                && ! is_int($id)
            )
            || (string) $id === ''
        ) {
            return;
        }

        $file = $this->fileRepository->fetchIn([(string) $id])->first();

        if ($file instanceof File) {
            $this->fileStorage->delete($file);
        }
    }

    private function normalizeStorageConfigId(mixed $configId): string
    {
        if (! is_scalar($configId) && $configId !== null) {
            throw new InvalidArgumentException('Skin config id must be a scalar value.');
        }

        $id = trim((string) ($configId ?? ''));

        if (
            $id !== ''
            && (
                in_array($id, [
                    '.',
                    '..',
                ], true)
                || preg_match('/\A[A-Za-z0-9._:-]+\z/', $id) !== 1
            )
        ) {
            throw new InvalidArgumentException('Skin config id contains unsupported characters.');
        }

        return $id;
    }
}
