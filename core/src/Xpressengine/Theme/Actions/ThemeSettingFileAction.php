<?php

/**
 * Class ThemeSettingFileAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Actions;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Media\MediaManager;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage as FileStorage;
use Xpressengine\Theme\Stores\ThemeConfigStore;

/**
 * Class ThemeSettingFileAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeSettingFileAction
{
    private const string DELETE_FILE_MARKER = '__delete_file__';

    private const string CONFIG_ID_KEY = '_configId';

    public function __construct(
        private ThemeConfigStore $themeConfigStore,
        private FileRepository $fileRepository,
        private FileStorage $fileStorage,
        private MediaManager $mediaManager,
    ) {
    }

    public function resolveFileReferences(ConfigEntity $themeConfigEntity, array $themeConfigPayload): array
    {
        foreach ($themeConfigPayload as $themeSettingKey => $themeSettingValue) {
            if ($themeSettingValue instanceof UploadedFile) {
                $themeConfigPayload[$themeSettingKey] = $this->storeUploadedThemeSettingFile(
                    $themeConfigEntity,
                    (string) $themeSettingKey,
                    $themeSettingValue,
                );

                continue;
            }

            if ($themeSettingValue !== self::DELETE_FILE_MARKER) {
                continue;
            }

            $this->removeThemeSettingFileBinding($themeConfigEntity, (string) $themeSettingKey);
            $themeConfigPayload[$themeSettingKey] = null;
        }

        return $themeConfigPayload;
    }

    public function deleteThemeConfigFileBindings(string $themeConfigId): void
    {
        $this->fileStorage->unBindAll($this->validateConfigId($themeConfigId), remove: true);
    }

    private function storeUploadedThemeSettingFile(
        ConfigEntity $themeConfigEntity,
        string $themeSettingKey,
        UploadedFile $uploadedFile,
    ): array {
        $id = $this->validateConfigId($themeConfigEntity->get(self::CONFIG_ID_KEY));
        $this->removeThemeSettingFileBinding($themeConfigEntity, $themeSettingKey);
        $file = $this->fileStorage->upload(
            $uploadedFile,
            $this->themeConfigStore->storagePath().$id,
            disk: $this->themeConfigStore->storageDisk(),
        );
        $this->fileStorage->bind($id, $file);
        $payload = [
            'id' => $file->getKey(),
            'filename' => $file->clientname,
        ];

        if ($this->mediaManager->is($file)) {
            $payload['path'] = $this->mediaManager->make($file)->url();
        }

        return $payload;
    }

    private function removeThemeSettingFileBinding(ConfigEntity $themeConfigEntity, string $themeSettingKey): void
    {
        $id = $this->validateConfigId($themeConfigEntity->get(self::CONFIG_ID_KEY));
        $fileId = $themeConfigEntity->get("{$themeSettingKey}.id");

        if (
            (
                ! is_string($fileId)
                && ! is_int($fileId)
            )
            || (string) $fileId === ''
        ) {
            return;
        }

        $file = $this->fileRepository->fetchIn([(string) $fileId])->first();

        if ($file !== null) {
            $this->fileStorage->unBind($id, $file, remove: true);
        }
    }

    private function validateConfigId(mixed $id): string
    {
        if (
            ! is_string($id)
            || $id === ''
            || preg_match('~\A[A-Za-z0-9_@.:-]+(?:/[A-Za-z0-9_@.:-]+)*\z~', $id) !== 1
        ) {
            throw new InvalidArgumentException('Invalid theme configuration ID.');
        }

        foreach (explode('/', $id) as $segment) {
            if ($segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('Invalid theme configuration ID.');
            }
        }

        return $id;
    }
}
