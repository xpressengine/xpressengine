<?php

/**
 * Class SkinSettingsAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Actions;

use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Skin\Values\SkinTarget;

/**
 * Class SkinSettingsAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinSettingsAction
{
    public function __construct(
        private SkinInstanceStore $skinInstanceStore,
        private SkinSettingFileAction $skinSettingFileAction,
    ) {
    }

    public function saveConfig(array|string $target, SkinEntity $skinEntity): void
    {
        $key = SkinTarget::buildStoreKey($target);
        $id = $skinEntity->getId();
        $previous = $this->skinInstanceStore->getConfigs($key, $id);
        $previous = is_array($previous) ? $previous : [];
        $payload = $skinEntity->setting();
        $payload = $this->skinSettingFileAction->resolveFileReferences(
            $previous,
            is_array($payload) ? $payload : [],
        );
        unset($payload['_configId']);

        if (array_key_exists('_configId', $previous)) {
            $payload['_configId'] = $previous['_configId'];
        }
        $this->skinInstanceStore->setConfigs($key, $id, $payload);
    }
}
