<?php

/**
 * Class ZipArchiveValidator
 *
 * @category    Support
 * @package     Xpressengine\Support\Archive
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Support\Archive;

use Normalizer;
use ZipArchive;

/**
 * Class ZipArchiveValidator
 *
 * @category    Support
 * @package     Xpressengine\Support\Archive
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ZipArchiveValidator
{
    /**
     * 파일을 쓰기 전에 모든 항목과 대상 디렉터리의 경로 충돌을 확인한다.
     */
    public static function isSafe(
        ZipArchive $archive,
        string $destination,
        ZipExtractionPolicy $policy,
    ): bool {
        $maxEntries = config('xe.zip.max_entries', ZipExtractionPolicy::MAX_ENTRIES);
        $maxFileBytes = config('xe.zip.max_file_bytes', ZipExtractionPolicy::MAX_FILE_BYTES);
        $remainingTotalBytes = config(
            'xe.zip.max_total_bytes',
            ZipExtractionPolicy::MAX_TOTAL_BYTES,
        );
        $maxCompressionRatio = config('xe.zip.max_ratio', ZipExtractionPolicy::MAX_RATIO);

        foreach ([
            $maxEntries,
            $maxFileBytes,
            $remainingTotalBytes,
            $maxCompressionRatio,
        ] as $limit) {
            if (! is_int($limit) || $limit < 1) {
                return false;
            }
        }

        if ($archive->numFiles === 0 || $archive->numFiles > $maxEntries) {
            return false;
        }

        $registeredPaths = [];

        for ($index = 0; $index < $archive->numFiles; ++$index) {
            $entry = $archive->statIndex($index);

            if (
                $entry === false
                || $entry['size'] < 0
                || $entry['comp_size'] < 0
                || $entry['size'] > $maxFileBytes
                || $entry['size'] > $remainingTotalBytes
                || $entry['size'] > $entry['comp_size'] * $maxCompressionRatio
                || ($entry['encryption_method'] ?? 0) !== ZipArchive::EM_NONE
                || ! self::isSafeEntry($archive, $index, $entry['name'], $entry['size'])
                || ! self::registerEntryPath(
                    $registeredPaths,
                    $entry['name'],
                    $destination,
                    $maxEntries,
                    $policy,
                )
            ) {
                return false;
            }

            $remainingTotalBytes -= $entry['size'];
        }

        return true;
    }

    private static function isSafeEntry(
        ZipArchive $archive,
        int $index,
        string $name,
        int $size,
    ): bool {
        if (
            $name === ''
            || strlen($name) > ZipExtractionPolicy::MAX_PATH_BYTES
            || ! mb_check_encoding($name, 'UTF-8')
            || preg_match('~[\\\\:\x00-\x1f\x7f]|^/|//|[. ](?:/|$)~', $name)
            || substr_count(rtrim($name, '/'), '/') >= ZipExtractionPolicy::MAX_PATH_DEPTH
        ) {
            return false;
        }

        $isDirectory = str_ends_with($name, '/');

        if ($isDirectory && $size !== 0) {
            return false;
        }

        $system = 0;
        $attributes = 0;

        if (! $archive->getExternalAttributesIndex($index, $system, $attributes)) {
            return false;
        }

        // 파일 유형 비트가 없는 ZIP도 허용하되, 압축 당시의 권한은 복원하지 않는다.
        $mode = $attributes >> 16;
        $fileType = $mode & 0170_000;
        $expectedType = $isDirectory ? 0040_000 : 0100_000;

        return ($mode & 06_000) === 0
            && ($fileType === 0 || $fileType === $expectedType);
    }

    /**
     * ZIP에 따로 기록되지 않은 상위 디렉터리도 항목 수에 포함한다.
     *
     * @param array<string|int, string> $registeredPaths 정규화한 경로별 원본 경로. 디렉터리는 /로 끝난다.
     */
    private static function registerEntryPath(
        array &$registeredPaths,
        string $entryName,
        string $destination,
        int $maxEntries,
        ZipExtractionPolicy $policy,
    ): bool {
        $relativePath = '';
        $segments = explode('/', rtrim($entryName, '/'));
        $lastIndex = array_key_last($segments);

        foreach ($segments as $index => $segment) {
            $relativePath .= ($index === 0 ? '' : '/').$segment;
            $isParent = $index !== $lastIndex;
            $isDirectory = $isParent || str_ends_with($entryName, '/');

            if (! $policy->allowsSegment($segment, $index === 0 && ! $isDirectory)) {
                return false;
            }

            $pathKey = mb_strtolower(Normalizer::normalize($relativePath), 'UTF-8');

            if (isset($registeredPaths[$pathKey])) {
                if (! $isDirectory || $registeredPaths[$pathKey] !== $relativePath.'/') {
                    return false;
                }

                if ($isParent) {
                    continue;
                }
            } elseif (count($registeredPaths) >= $maxEntries || strlen($segment) > ZipExtractionPolicy::MAX_SEGMENT_BYTES) {
                return false;
            }

            $targetPath = $destination.'/'.$relativePath;

            if (
                is_link($targetPath)
                || (file_exists($targetPath) && ! ($isDirectory ? is_dir($targetPath) : is_file($targetPath)))
            ) {
                return false;
            }

            $registeredPaths[$pathKey] = $isDirectory ? $relativePath.'/' : $relativePath;
        }

        return true;
    }
}
