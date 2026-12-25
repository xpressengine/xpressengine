<?php

/**
 * Class DownloadFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Actions;

use Illuminate\Contracts\Routing\ResponseFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Xpressengine\Storage\Consts\StorageFilenamePolicy;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\Factories\TempFileFactory;
use Xpressengine\Storage\FilesystemHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class DownloadFileAction
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DownloadFileAction
{
    private const int STREAM_CHUNK_SIZE = 8_192;

    public function __construct(
        private FileRepository $fileRepository,
        private FilesystemHandler $filesystemHandler,
        private TempFileFactory $tempFileFactory,
        private ResponseFactory $responseFactory,
    ) {
    }

    public function download(File $file, ?string $name = null): BinaryFileResponse
    {
        $downloadName = $this->prepareDownload($file, $name);
        $response = $this->responseFactory->download(
            $this->tempFileFactory->create($file->getContent()),
            $downloadName,
        );
        $response->deleteFileAfterSend(shouldDelete: true);

        return $response;
    }

    public function streamDownload(File $file, ?string $name = null): StreamedResponse
    {
        $downloadName = $this->prepareDownload($file, $name);

        return $this->responseFactory->streamDownload(function () use ($file): void {
            $stream = $this->filesystemHandler->readStream($file);

            try {
                while (! feof($stream)) {
                    $chunk = fread($stream, self::STREAM_CHUNK_SIZE);

                    throw_if(
                        $chunk === false,
                        FileDoesNotExistException::class,
                    );

                    echo $chunk;
                }
            } finally {
                fclose($stream);
            }
        }, $downloadName);
    }

    private function prepareDownload(File $file, ?string $name): string
    {
        if ($this->filesystemHandler->exists($file) === false) {
            throw new FileDoesNotExistException();
        }

        $this->fileRepository->increment($file, column: 'download_count');

        return $this->sanitizeDownloadName((string) ($name ?: $file->clientname));
    }

    private function sanitizeDownloadName(string $filename): string
    {
        $normalizedFilename = str_replace(',', ' ', $filename);
        $normalizedFilename = str_replace([
            '%',
            '/',
            '\\',
            "\r",
            "\n",
        ], '', $normalizedFilename);
        $normalizedFilename = trim($normalizedFilename);

        if ($normalizedFilename === '') {
            return StorageFilenamePolicy::SAFE_DOWNLOAD_NAME_FALLBACK;
        }

        return $normalizedFilename;
    }
}
