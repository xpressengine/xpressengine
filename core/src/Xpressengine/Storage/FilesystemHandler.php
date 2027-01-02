<?php

/**
 * Class FilesystemHandler
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage;

use Illuminate\Contracts\Filesystem\Filesystem as StorageDisk;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter as S3Adapter;
use League\Flysystem\AwsS3V3\PortableVisibilityConverter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\Visibility;
use League\Flysystem\WhitespacePathNormalizer;
use League\MimeTypeDetection\FinfoMimeTypeDetector;
use RuntimeException;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;
use Xpressengine\Storage\Models\File;

/**
 * Class FilesystemHandler
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FilesystemHandler
{
    protected FilesystemManager $filesystem;

    public function __construct(FilesystemManager $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    public function read(File $file): string
    {
        try {
            $content = $this->getDisk($file->disk)->get($file->getPathname());
        } catch (UnableToReadFile $error) {
            throw new FileDoesNotExistException([], 0, $error);
        }

        if (! is_string($content)) {
            throw new FileDoesNotExistException;
        }

        return $content;
    }

    public function readStream(File $file)
    {
        try {
            $stream = $this->getDisk($file->disk)->readStream($file->getPathname());
        } catch (UnableToReadFile $error) {
            throw new FileDoesNotExistException([], 0, $error);
        }

        if (! is_resource($stream)) {
            throw new FileDoesNotExistException;
        }

        return $stream;
    }

    public function store(string $content, string $pathname, string $disk, mixed $option = []): bool
    {
        $filesystem = $this->getDisk($disk);

        return $filesystem->put($pathname, $content, $this->writeOptions($filesystem, $disk, $pathname, $option));
    }

    /**
     * Returns null only when another object already owns the destination.
     */
    public function storeExclusive(string $content, string $pathname, string $disk, mixed $options = []): ?bool
    {
        $filesystem = $this->getDisk($disk);
        $pathname = (new WhitespacePathNormalizer)->normalizePath($pathname);

        if ($filesystem instanceof LocalFilesystemAdapter) {
            $options = $this->writeOptions($filesystem, $disk, $pathname, $options);
            $destination = $filesystem->path($pathname);

            if (! is_dir(dirname($destination))) {
                $directoryVisibility = $options['directory_visibility'] ?? $filesystem->getConfig()['directory_visibility']
                    ?? $options['visibility'] ?? $filesystem->getConfig()['visibility'] ?? Visibility::PRIVATE;
                $filesystem->getDriver()->createDirectory(dirname($pathname), ['visibility' => $directoryVisibility]);
            }
            $stream = @fopen($destination, 'xb');

            if ($stream === false) {
                return file_exists($destination) || is_link($destination) ? null : false;
            }

            $written = false;

            try {
                $visibility = $options['visibility'] ?? $filesystem->getConfig()['visibility'] ?? null;

                if ($visibility !== null && ! $filesystem->setVisibility($pathname, $visibility)) {
                    return false;
                }

                $written = fwrite($stream, $content) === strlen($content) && fflush($stream);

                return $written;
            } finally {
                fclose($stream);

                if (! $written) {
                    $filesystem->delete($pathname);
                }
            }
        }

        if ($filesystem instanceof AwsS3V3Adapter) {
            $config = $filesystem->getConfig();
            $key = $filesystem->path($pathname);
            $options = $this->writeOptions($filesystem, $disk, $pathname, $options);

            try {
                $filesystem->getClient()->putObject([
                    'Bucket' => $config['bucket'],
                    'Key' => $key,
                    'Body' => $content,
                    'IfNoneMatch' => '*',
                ] + $this->s3WriteOptions($key, $content, $config, $options));

                return true;
            } catch (\Aws\S3\Exception\S3Exception $exception) {
                if ($exception->getStatusCode() === 412 || $exception->getAwsErrorCode() === 'ConditionalRequestConflict') {
                    return null;
                }

                throw $exception;
            }
        }

        throw new RuntimeException('Storage disk does not support exclusive creation: '.$disk);
    }

    public function delete(File $file): bool
    {
        if (! $this->exists($file)) {
            return false;
        }

        return $this->getDisk($file->disk)->delete($file->getPathname());
    }

    public function exists(File $file): bool
    {
        return $this->getDisk($file->disk)->exists($file->getPathname());
    }

    protected function getDisk(string $name): StorageDisk
    {
        return $this->filesystem->disk($name);
    }

    private function writeOptions(StorageDisk $filesystem, string $disk, string $pathname, mixed $option): array
    {
        $option = is_string($option) ? ['visibility' => $option] : (array) $option;

        if (
            $disk === 'local'
            && $filesystem instanceof LocalFilesystemAdapter
            && \Illuminate\Container\Container::getInstance() instanceof \Illuminate\Contracts\Foundation\Application
            && $filesystem->path('public') === storage_path('app/public')
        ) {
            $config = $filesystem->getConfig();

            if (
                ! isset($config['directory_visibility'])
                && ! isset($config['visibility'])
                && ! isset($option['directory_visibility'])
                && ($option['visibility'] ?? Visibility::PUBLIC) === Visibility::PUBLIC
                && $this->isPublicUpload($pathname)
            ) {
                $option['directory_visibility'] = Visibility::PUBLIC;
            }
        }

        return $option;
    }

    private function s3WriteOptions(string $key, string $content, array $config, array $options): array
    {
        $visibility = $options['visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE;
        $defaults = $config['options'] ?? [];
        $options += $defaults;

        // Match Flysystem's upload headers without letting the SDK switch to multipart upload.
        $params = [];

        foreach (S3Adapter::AVAILABLE_OPTIONS as $name) {
            if (isset($options[$name])) {
                $params[$name] = $options[$name];
            }
        }

        if (! isset($params['ContentType'])) {
            $mime = ($options['mimetype'] ?? null) ?: (new FinfoMimeTypeDetector)->detectMimeType($key, $content);

            if ($mime !== null) {
                $params['ContentType'] = $mime;
            }
        }

        if (! array_key_exists('ACL', $options)) {
            $params['ACL'] = (new PortableVisibilityConverter)->visibilityToAcl((string) $visibility);
        } elseif (! $options['ACL'] || (array_key_exists('ACL', $defaults) && ! $defaults['ACL'])) {
            // ACL-disabled buckets reject even an explicit private ACL.
            unset(
                $params['ACL'],
                $params['GrantFullControl'],
                $params['GrantRead'],
                $params['GrantReadACP'],
                $params['GrantWriteACP'],
            );
        }

        return $params;
    }

    private function isPublicUpload(string $pathname): bool
    {
        $path = (new WhitespacePathNormalizer)->normalizePath($pathname);

        if (! str_starts_with($path, 'public/')) {
            return false;
        }

        $directory = storage_path('app/public');

        if (is_link($directory)) {
            return false;
        }

        foreach (explode('/', substr($path, strlen('public/')), -1) as $segment) {
            $directory .= DIRECTORY_SEPARATOR.$segment;

            if (is_link($directory)) {
                return false;
            }
        }

        return true;
    }
}
