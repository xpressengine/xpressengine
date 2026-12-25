<?php

/**
 * Class Thumbnailer
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media;

use Intervention\Image\ImageManager;
use Xpressengine\Media\Commands\CommandInterface;
use Xpressengine\Media\Coordinators\Dimension;
use Xpressengine\Media\Exceptions\PropertyNotSetException;

/**
 * Class Thumbnailer
 *
 * 이미지 섬네일 생성 처리
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Thumbnailer
{
    /**
     * ImageManager instance
     *
     * @var ImageManager
     */
    protected static $manager;

    /**
     * Origin image content
     *
     * @var string
     */
    protected $image;

    /**
     * Be executed commands
     *
     * @var CommandInterface[]
     */
    protected $commands = [];

    /**
     * Constructor
     */
    public function __construct()
    {
        //
    }

    /**
     * Set Intervention image manager
     *
     * @param ImageManager $manager ImageManager instance
     * @return void
     */
    public static function setManager(ImageManager $manager)
    {
        static::$manager = $manager;
    }

    /**
     * Get Intervention image manager
     *
     * @return ImageManager $manager ImageManager instance
     */
    public static function getManager()
    {
        return static::$manager;
    }

    /**
     * Set target image
     *
     * @param string $image image content
     * @return $this
     */
    public function setOrigin($image)
    {
        $this->image = $image;

        return $this;
    }

    /**
     * Add command
     *
     * @param CommandInterface $command command instance
     * @return $this
     */
    public function addCommand(CommandInterface $command)
    {
        $this->commands[] = $command;

        return $this;
    }

    /**
     * Generate thumbnail image
     *
     * @return string image content
     * @throws PropertyNotSetException
     */
    public function generate()
    {
        if (count($this->commands) < 1 || $this->image === null) {
            throw new PropertyNotSetException();
        }

        $image = static::$manager->read($this->image);
        $width = $image->width();
        $height = $image->height();

        foreach ($this->commands as $command) {
            $command->setOriginDimension(new Dimension($width, $height));
            $method = $command->getMethod();
            $args = $command->getExecArgs();

            // Keep XE command names and argument positions independent of Intervention's API.
            $image = match ($method) {
                'fit' => $image->cover($args[0], $args[1], $args[3] ?? 'center'),
                'widen' => $image->scale(width: $args[0]),
                'heighten' => $image->scale(height: $args[0]),
                default => $image->$method(...$args),
            };
        }

        return (string) $image->encodeByMediaType(quality: 90);
    }
}
