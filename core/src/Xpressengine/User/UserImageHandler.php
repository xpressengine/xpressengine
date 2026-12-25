<?php

/**
 * Class UserImageHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Closure;
use Exception;
use Intervention\Image\ImageManager;
use Xpressengine\Media\MediaManager;
use Xpressengine\Storage\Storage;

/**
 * Class UserImageHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class UserImageHandler
{
    private $storage;

    private $mediaManager;

    private $imageManagerResolver;

    private $profileImgConfig;

    public function __construct(
        Storage $storage,
        MediaManager $mediaManager,
        Closure $imageManagerResolver,
        array $profileImgConfig,
    ) {
        $this->storage = $storage;
        $this->mediaManager = $mediaManager;
        $this->imageManagerResolver = $imageManagerResolver;
        $this->profileImgConfig = $profileImgConfig;
    }

    public function updateUserProfileImage(UserInterface $user, $profileFile)
    {
        $disk = array_get($this->profileImgConfig, 'storage.disk');
        $path = array_get($this->profileImgConfig, 'storage.path');
        $size = array_get($this->profileImgConfig, 'size');
        /** @var ImageManager $imageManager */
        $imageManager = call_user_func($this->imageManagerResolver);
        $image = $imageManager->read($profileFile);
        $image = $image->cover($size['width'], $size['height']);

        $this->removeUserProfileImage($user);

        $id = $user->getId();
        $file = $this->storage->create(
            $image->encode()->toString(),
            $path."/{$id}",
            $id,
            $disk,
        );

        return $file->id;
    }

    public function removeUserProfileImage(UserInterface $user)
    {
        if (! empty($user->profileImageId)) {
            $file = $this->storage->find($user->profileImageId);

            if ($file !== null) {
                try {
                    $this->storage->delete($file);
                } catch (Exception) {
                    // Preserve best-effort removal of existing profile files.
                }
            }
        }
    }
}
