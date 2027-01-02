<?php

/**
 * Class MediaManager
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\Exceptions\UnknownTypeException;
use Xpressengine\Media\Handlers\MediaHandler;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;

/**
 * Class MediaManager
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @method Handlers\ImageHandler|null images()
 * @method Handlers\AudioHandler|null audios()
 * @method Handlers\VideoHandler|null videos()
 */
class MediaManager
{
    protected $storage;

    protected $factory;

    protected $config = [];

    protected $handlers = [];

    public function __construct(Storage $storage, CommandFactory $factory, array $config)
    {
        $this->storage = $storage;
        $this->factory = $factory;
        $this->config = $config;
    }

    public function __call($name, $arguments)
    {
        $name = Str::singular($name);

        return $this->handlers[$name] ?? null;
    }

    public function getHandler($type)
    {
        if (isset($this->handlers[$type]) !== true) {
            throw new UnknownTypeException;
        }

        return $this->handlers[$type];
    }

    public function getHandlerByFile(File $file)
    {
        if (! $type = $this->getFileType($file)) {
            throw new UnknownTypeException;
        }

        return $this->getHandler($type);
    }

    public function getFileType(File $file)
    {
        foreach ($this->handlers as $type => $handler) {
            if ($handler->isAvailable($file->mime) === true) {
                return $type;
            }
        }

        return null;
    }

    public function getHandlerByMedia(Media $media)
    {
        return $this->getHandler($media->getType());
    }

    public function make(File $file)
    {
        return $this->getHandlerByFile($file)->make($file);
    }

    public function cast(File $file)
    {
        return $this->getHandlerByFile($file)->makeModel($file);
    }

    public function is(File $file)
    {
        return $this->getFileType($file) !== null;
    }

    public function delete(Media $media)
    {
        return $media->getConnection()->transaction(function () use ($media) {
            $this->metaDelete($media);

            return $this->storage->delete($media);
        });
    }

    public function metaDelete(Media $media)
    {
        if ($media->meta) {
            $media->meta->delete();
        }
    }

    public function createThumbnails(
        Media $media,
        $type = null,
        ?array $dimensions = null,
        $path = null,
        $disk = null,
        $option = [],
    ) {
        $type = strtolower($type ?: $this->config['type']);
        $path = $path ?: $this->config['path'];
        $disk = $disk ?: $this->config['disk'];
        $dimensions = $dimensions ?: value($this->config['dimensions'] ?? []);
        $handler = $this->getHandlerByMedia($media);

        if (! $content = $handler->getPicture($media)) {
            return [];
        }

        $thumbnails = [];

        foreach ($dimensions as $code => $dimension) {
            $command = $this->factory->make($type);
            $command->setDimension(new Dimension($dimension['width'], $dimension['height']));
            $thumbnails[] = $this->getHandler(Media::TYPE_IMAGE)->createThumbnails(
                $content,
                $command,
                $code,
                $disk,
                $path,
                $media->getOriginKey(),
                $option,
            );
        }

        return new Collection($thumbnails);
    }

    public function getDerives(Media $media)
    {
        $files = $media->getRawDerives();

        foreach ($files as $key => $file) {
            $files[$key] = $this->is($file) ? $this->make($file) : null;
        }

        return $files->filter();
    }

    public function extend($type, MediaHandler $handler)
    {
        $this->handlers[$type] = $handler;
    }
}
