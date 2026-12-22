<?php

/**
 * This file is file content I/O handling from disk
 *
 * PHP version 7
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace Xpressengine\Storage;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\Visibility;
use League\Flysystem\WhitespacePathNormalizer;
use Xpressengine\Storage\Exceptions\FileDoesNotExistException;

/**
 * Class FilesystemHandler
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class FilesystemHandler
{
    /**
     * filesystem manager instance
     *
     * @var FilesystemManager
     */
    protected $filesystem;

    /**
     * constructor
     *
     * @param FilesystemManager $filesystem filesystem manager instance
     * @param string|null $localPublicPath web-accessible directory on the local disk
     */
    public function __construct(
        FilesystemManager $filesystem,
        private readonly ?string $localPublicPath = null,
    ) {
        $this->filesystem = $filesystem;
    }

    /**
     * read file contents
     *
     * @param File $file file instance
     * @return string
     * @throws FileDoesNotExistException
     */
    public function read(File $file)
    {
        try {
            $content = $this->getDisk($file->disk)->get($file->getPathname());
        } catch (UnableToReadFile $e) {
            throw new FileDoesNotExistException([], 0, $e);
        }

        if ($content === null || $content === false) {
            throw new FileDoesNotExistException;
        }

        return $content;
    }

    /**
     * @return resource
     * @throws FileDoesNotExistException
     */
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

    /**
     * file content to disk storage
     *
     * @param string $content file content
     * @param string $pathname be saved path and file name
     * @param string $disk be saved disk name
     * @param mixed $option disk option (ex. aws s3 'visibility: public')
     * @return bool
     */
    public function store(
        $content,
        $pathname,
        $disk,
        $option = [],
    ) {
        $filesystem = $this->getDisk($disk);

        // XE also writes public uploads through the otherwise private local disk.
        if ($disk === 'local'
            && $this->localPublicPath !== null
            && $filesystem instanceof LocalFilesystemAdapter
            && $filesystem->path('public') === $this->localPublicPath
        ) {
            $config = $filesystem->getConfig();
            $option = is_string($option) ? ['visibility' => $option] : (array) $option;

            if (! isset($config['directory_visibility'])
                && ! isset($config['visibility'])
                && ! isset($option['directory_visibility'])
                && ($option['visibility'] ?? Visibility::PUBLIC) === Visibility::PUBLIC
                && $this->isPublicUpload($pathname)
            ) {
                $option['directory_visibility'] = Visibility::PUBLIC;
            }
        }

        return $filesystem->put($pathname, $content, $option);
    }

    private function isPublicUpload(string $pathname): bool
    {
        // Early Laravel 13 releases do not normalize relative paths in disk()->path().
        $path = (new WhitespacePathNormalizer)->normalizePath($pathname);
        if (! str_starts_with($path, 'public/')) {
            return false;
        }

        // A link under public/ may lead back into private storage.
        $directory = $this->localPublicPath;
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

    /**
     * remove file from storage
     *
     * @param File $file file instance
     * @return bool
     */
    public function delete(File $file)
    {
        if (! $this->exists($file)) {
            return false;
        }

        return $this->getDisk($file->disk)->delete($file->getPathname());
    }

    /**
     * check exists a file
     *
     * @param File $file file instance
     * @return bool
     */
    public function exists(File $file)
    {
        return $this->getDisk($file->disk)->exists($file->getPathname());
    }

    /**
     * filesystem manager instance
     *
     * @return FilesystemManager
     */
    public function getFilesystem()
    {
        return $this->filesystem;
    }

    /**
     * returns disk filesystem
     *
     * @param string $name disk name
     * @return \Illuminate\Contracts\Filesystem\Filesystem
     */
    protected function getDisk($name)
    {
        return $this->filesystem->disk($name);
    }
}
