<?php

/**
 * Class ImageRepository
 *
 * @category    Media
 * @package     Xpressengine\Media\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Models\Media;

/**
 * Class ImageRepository
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @extends MediaRepository<\Xpressengine\Media\Models\Image>
 */
class ImageRepository extends MediaRepository
{
    /**
     * Get a thumbnail image
     *
     * @param Media $media media instance
     * @param string $type thumbnail make type
     * @param string $dimension dimension code
     * @param bool $defaultSelf if set true, returns self when thumbnail not exists
     * @param bool $strict use strict
     *
     * @return Image|Media|null
     */
    public function getThumbnail(
        Media $media,
        $type,
        $dimension,
        $defaultSelf = true,
        $strict = false,
    ) {
        $images = $this->fileQuery()->derives($media)->get();
        $image = $images->first(function ($image) use ($type, $dimension) {
            return $image->meta->type === $type && $image->meta->code === $dimension;
        });

        if ($strict) {
            return (! $image && $defaultSelf) ? $media : $image;
        }

        $image = $images->first(function ($image) use ($dimension) {
            return $image->meta->code === $dimension;
        });
        $image = $image ?: $images->first();

        return (! $image && $defaultSelf) ? $media : $image;
    }

    /**
     * Get thumbnails
     *
     * @param Media $media media instance
     * @param null|string $type thumbnail make type
     *
     * @return Collection<int, Image>
     */
    public function getThumbnails(Media $media, $type = null)
    {
        $query = $this->fileQuery()->derives($media);

        if ($type !== null) {
            $query->whereHas(
                'meta',
                function ($query) use ($type) {
                    $query->where('type', $type);
                },
            );
        }

        return $query->get();
    }
}
