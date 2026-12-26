<?php

/**
 * Class MimeFilter
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Support;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\File as BaseFile;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Storage\Consts\StorageFilenamePolicy;
use Xpressengine\Storage\Consts\StorageMimeFilterType;
use Xpressengine\Storage\Stores\FilesystemConfigStore;

/**
 * Class MimeFilter
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class MimeFilter
{
    public function __construct(
        protected FilesystemConfigStore $filesystemConfigStore,
    ) {
    }

    public function isValid(BaseFile $file, ?string $filterType = null): bool
    {
        $extension = $this->extension($file);

        return $this->allows(
            file: $file,
            extension: $extension,
            filterType: $filterType,
        );
    }

    public function allows(BaseFile $file, string $extension, ?string $filterType = null): bool
    {
        $extension = strtolower($extension);
        $mime = strtolower((string) $file->getMimeType());

        if ($this->isBlocked($extension, $mime)) {
            return false;
        }

        $filterType = $this->resolveFilterType(filterType: $filterType ?: $this->getDefaultFilter());

        if ($filterType === StorageMimeFilterType::NONE) {
            return true;
        }

        return match ($filterType) {
            StorageMimeFilterType::ALLOWLIST => $this->passesAllowlistFilter($extension, $mime),
            StorageMimeFilterType::LISTED_CHECK => $this->passesListedCheckFilter(
                $extension,
                $mime,
            ),
            default => throw new InvalidArgumentException("Filter [{$filterType}] not supported."),
        };
    }

    public function getDefaultFilter(): string
    {
        return $this->filesystemConfigStore->defaultMimeFilter();
    }

    public function blocksFilename(string $filename, string $mime = ''): bool
    {
        if (StorageFilenamePolicy::hasUnsafeUploadName($filename)) {
            return true;
        }

        // Check each extension without treating ordinary dotted names as invalid.
        $parts = explode('.', strtolower($filename));
        $mime = strtolower($mime);

        for ($index = count($parts) - 1; $index > 0; --$index) {
            if ($this->isBlocked(rtrim($parts[$index]), $mime)) {
                return true;
            }

            $mime = '';
        }

        return $mime !== '' && $this->isBlocked('', $mime);
    }

    protected function passesAllowlistFilter(string $extension, string $mimeType): bool
    {
        $mimeMap = $this->mimeMap(
            filterType: StorageMimeFilterType::ALLOWLIST,
        );

        if ($extension === '') {
            return $this->isSupportedMimeType($mimeMap, $mimeType);
        }

        $allowedMimeTypes = $mimeMap[$extension] ?? [];

        return in_array($mimeType, (array) $allowedMimeTypes, strict: true);
    }

    private function extension(BaseFile $file): string
    {
        $extension = $file instanceof UploadedFile ? $file->getClientOriginalExtension() : $file->getExtension();

        if ($extension !== '') {
            return strtolower($extension);
        }

        return strtolower($file->guessExtension() ?? '');
    }

    private function resolveFilterType(string $filterType): string
    {
        return strtolower((string) $filterType);
    }

    private function isBlocked(string $extension, string $mime): bool
    {
        $blocklist = $this->mimeMap('blocked');

        if ($blocklist === [] || isset($blocklist[$extension])) {
            return true;
        }

        $separator = strpos($mime, ';');

        if ($separator !== false) {
            $mime = rtrim(substr($mime, 0, $separator));
        }

        foreach ($blocklist as $extensionPattern => $mimePatterns) {
            if ($this->matchesBlockPattern($extension, $extensionPattern)) {
                return true;
            }

            foreach ((array) $mimePatterns as $mimePattern) {
                if ($this->matchesBlockPattern($mime, $mimePattern)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function matchesBlockPattern(string $value, string $pattern): bool
    {
        return $value === $pattern
            || (str_ends_with($pattern, '*') && str_starts_with($value, substr($pattern, 0, -1)));
    }

    private function passesListedCheckFilter(string $extension, string $mimeType): bool
    {
        $mimeMap = $this->mimeMap(
            filterType: StorageMimeFilterType::LISTED_CHECK,
        );

        if ($extension === '') {
            return ! $this->isSupportedMimeType($mimeMap, $mimeType);
        }

        if (! $listedMimeTypes = $mimeMap[$extension] ?? null) {
            return true;
        }

        return in_array($mimeType, (array) $listedMimeTypes, strict: true);
    }

    private function isSupportedMimeType(array $mimeMap, string $mimeType): bool
    {
        foreach ($mimeMap as $types) {
            if (in_array($mimeType, (array) $types, true)) {
                return true;
            }
        }

        return false;
    }

    private function mimeMap(string $filterType): array
    {
        return $this->filesystemConfigStore->mimeMap(
            $filterType,
        );
    }
}
