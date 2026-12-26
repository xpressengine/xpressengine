<?php

/**
 * Class MediaRepository
 *
 * @category    Media
 * @package     Xpressengine\Media\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Repositories;

use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Media\Models\Media;
use Xpressengine\Storage\FileRepository;
use Xpressengine\Storage\Models\File;

/**
 * Class MediaRepository
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TMedia of Media = Media
 * @extends FileRepository<TMedia>
 */
abstract class MediaRepository extends FileRepository
{
    /**
     * @var array<class-string<self>, class-string<Media>>
     */
    private static array $models = [];

    /**
     * Set media model class.
     *
     * @param class-string<Media> $model model class
     */
    public static function setModel(string $model): void
    {
        self::$models[static::class] = $model;
    }

    /**
     * query
     *
     * @return Builder<TMedia>
     */
    public function query(): Builder
    {
        return parent::query()->with('meta');
    }

    /**
     * @return class-string<File>
     */
    protected function modelClass(): string
    {
        return self::$models[static::class] ?? parent::modelClass();
    }
}
