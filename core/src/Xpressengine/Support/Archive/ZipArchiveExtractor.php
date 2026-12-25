<?php

/**
 * Class ZipArchiveExtractor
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

use RuntimeException;
use ZipArchive;

/**
 * Class ZipArchiveExtractor
 *
 * @category    Support
 * @package     Xpressengine\Support\Archive
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ZipArchiveExtractor
{
    private const int STREAM_CHUNK_BYTES = 65_536;

    /**
     * 실패 시 호출자가 작업 디렉터리 전체를 폐기해야 한다.
     */
    public static function extract(
        string $archivePath,
        string $destination,
        ZipExtractionPolicy $policy,
    ): void {
        $root = realpath($destination);

        if ($root === false || is_link($destination) || ! is_dir($root)) {
            throw new RuntimeException('Invalid ZIP extraction directory.');
        }

        clearstatcache(true, $archivePath);

        if (is_link($archivePath) || ! is_file($archivePath)) {
            throw new RuntimeException('Invalid ZIP archive file.');
        }

        $size = filesize($archivePath);

        if ($size === false || $size > ZipExtractionPolicy::maxArchiveBytes()) {
            throw new RuntimeException('ZIP archive size limit exceeded.');
        }

        $archive = new ZipArchive();

        if ($archive->open($archivePath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Failed to open zip file.');
        }

        try {
            if (! ZipArchiveValidator::isSafe($archive, $root, $policy)) {
                throw new RuntimeException('Unsafe zip entry or extraction limit exceeded.');
            }

            self::extractEntries($archive, $root);
        } finally {
            $closed = $archive->close();
        }

        if (! $closed) {
            throw new RuntimeException('Failed to close ZIP archive.');
        }
    }

    private static function extractEntries(ZipArchive $archive, string $root): void
    {
        for ($index = 0; $index < $archive->numFiles; ++$index) {
            $entry = $archive->statIndex($index);

            if ($entry === false) {
                throw new RuntimeException('Cannot read ZIP entry metadata.');
            }

            $isDirectory = str_ends_with($entry['name'], '/');
            $targetPath = $root.'/'.rtrim($entry['name'], '/');
            $directoryPath = $isDirectory ? $targetPath : dirname($targetPath);

            if (! is_dir($directoryPath) && ! mkdir($directoryPath, 0755, true)) {
                throw new RuntimeException('Cannot create ZIP extraction directory.');
            }

            if (! $isDirectory) {
                self::extractFileAtomically(
                    $archive,
                    $index,
                    $targetPath,
                    $entry['size'],
                    $entry['crc'],
                );
            }
        }
    }

    /**
     * 크기와 CRC 검증이 끝난 임시 파일로만 대상 파일을 교체한다.
     */
    private static function extractFileAtomically(
        ZipArchive $archive,
        int $index,
        string $targetPath,
        int $expectedBytes,
        int $expectedCrc,
    ): void {
        $temporaryPath = dirname($targetPath).'/.xe-'.bin2hex(random_bytes(16));
        $input = $archive->getStreamIndex($index);

        if ($input === false) {
            throw new RuntimeException('Cannot open ZIP entry.');
        }

        $removeTemporaryFile = false;

        try {
            $output = fopen($temporaryPath, 'xb');

            if ($output === false) {
                throw new RuntimeException('Cannot create temporary ZIP output.');
            }

            $removeTemporaryFile = true;

            try {
                self::copyAndVerifyStream($input, $output, $expectedBytes, $expectedCrc);
            } finally {
                fclose($output);
            }

            if (! rename($temporaryPath, $targetPath)) {
                throw new RuntimeException('Cannot publish extracted ZIP entry.');
            }

            $removeTemporaryFile = false;
        } finally {
            fclose($input);

            if ($removeTemporaryFile) {
                unlink($temporaryPath);
            }
        }
    }

    /**
     * @param resource $input
     * @param resource $output
     */
    private static function copyAndVerifyStream(
        $input,
        $output,
        int $remainingBytes,
        int $expectedCrc,
    ): void {
        // libzip이 압축 해제 또는 CRC 오류를 경고로 보고해도 즉시 중단한다.
        set_error_handler(static function (int $severity, string $message): never {
            throw new RuntimeException('ZIP entry stream error: '.$message);
        }, E_WARNING);

        try {
            $crcContext = hash_init('crc32b');

            while ($remainingBytes > 0) {
                $chunk = fread($input, min(self::STREAM_CHUNK_BYTES, $remainingBytes));

                if (
                    $chunk === false
                    || $chunk === ''
                    || fwrite($output, $chunk) !== strlen($chunk)
                ) {
                    throw new RuntimeException('Incomplete ZIP entry.');
                }

                hash_update($crcContext, $chunk);
                $remainingBytes -= strlen($chunk);
            }

            if (
                hash_final($crcContext) !== sprintf('%08x', $expectedCrc)
                || fread($input, 1) !== ''
                || ! feof($input)
                || ! fflush($output)
            ) {
                throw new RuntimeException('ZIP entry failed size or checksum verification.');
            }
        } finally {
            restore_error_handler();
        }
    }
}
