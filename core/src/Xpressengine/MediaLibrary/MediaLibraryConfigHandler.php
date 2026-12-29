<?php

/**
 * Class MediaLibraryConfigHandler
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\MediaLibrary;

use Xpressengine\MediaLibrary\Stores\MediaLibraryConfigStores;
use Xpressengine\MediaLibrary\Stores\MediaLibraryRuntimeConfigStore;

/**
 * Class MediaLibraryConfigHandler
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryConfigHandler
{
    public function __construct(
        private MediaLibraryConfigStores $mediaLibraryConfigStores,
        private MediaLibraryRuntimeConfigStore $mediaLibraryRuntimeConfigStore,
    ) {
    }

    public function initializeRuntimeConfig(): void
    {
        $this->mediaLibraryRuntimeConfigStore->initialize(
            $this->mediaLibraryConfigStores->get(),
        );
    }

    public function storeConfig(array $attribute): void
    {
        $this->mediaLibraryConfigStores->store(
            $attribute,
        );
    }
}
