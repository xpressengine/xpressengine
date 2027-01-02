<?php

/**
 * Class MediaLibraryRuntimeConfigStore
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Stores;

use Xpressengine\Config\ConfigEntity;

/**
 * Class MediaLibraryRuntimeConfigStore
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryRuntimeConfigStore
{
    private const string MEDIA_LIBRARY_CONFIG_KEY = 'xe.media.mediaLibrary';

    private const string THUMBNAIL_DIMENSIONS_CONFIG_KEY = 'xe.media.thumbnail.dimensions';

    public function initialize(?ConfigEntity $config): void
    {
        if ($config === null) {
            return;
        }

        $file = $config->get('file');
        $file = is_array($file) ? $file : [];
        $dimensions = $file['dimensions'] ?? [];
        $dimensions = is_array($dimensions) ? $dimensions : [];
        $existing = config(self::THUMBNAIL_DIMENSIONS_CONFIG_KEY);
        $sizes = is_array($existing) ? $existing : [];

        foreach ($dimensions as $code => $dimension) {
            if (! is_array($dimension)) {
                continue;
            }

            $size = $sizes[$code] ?? [];

            foreach (['width', 'height'] as $axis) {
                $value = filter_var($dimension[$axis] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

                if ($value !== false) {
                    $size[$axis] = $value;
                }
            }

            if (isset($size['width'], $size['height'])) {
                $sizes[$code] = $size;
            }
        }

        config([self::THUMBNAIL_DIMENSIONS_CONFIG_KEY => $sizes]);
        config([self::MEDIA_LIBRARY_CONFIG_KEY => [
            'max_size' => $file['max_size'] ?? '',
            'disallow_extensions' => $file['disallow_extensions'] ?? '',
        ]]);
    }

    public function mediaLibraryConfig(): array
    {
        $mediaLibraryConfig = config(
            self::MEDIA_LIBRARY_CONFIG_KEY,
            [],
        );

        return is_array($mediaLibraryConfig)
            ? $mediaLibraryConfig
            : [];
    }

    public function uploadMaxSize(): mixed
    {
        return $this->mediaLibraryConfig()['max_size'] ?? null;
    }

    public function allowedMimeTypes(string $extension): array
    {
        $map = config('filesystems.mimes.media', []);

        return (array) ($map[$extension] ?? []);
    }

    public function blockedExtensions(): mixed
    {
        return $this->mediaLibraryConfig()['disallow_extensions'] ?? null;
    }
}
