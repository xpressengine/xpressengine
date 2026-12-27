<?php

/**
 * Class AbstractTool
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Constructs;

use JsonSerializable;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;

/**
 * Class AbstractTool
 *
 * Shared editor tool lifecycle and frontend metadata contract.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractTool implements ComponentInterface, JsonSerializable
{
    use ComponentTrait;

    public function __construct(
        protected readonly string $instanceId,
    ) {
    }

    public function getInstanceId()
    {
        return $this->instanceId;
    }

    abstract public function initAssets();

    abstract public function compile($content);

    abstract public function getIcon();

    public function getOptions()
    {
        return [];
    }

    public function enable()
    {
        return true;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->getId(),
            'icon' => $this->getIcon(),
            'options' => $this->getOptions(),
            'enable' => $this->enable(),
        ];
    }

    public static function getInstanceSettingURI($instanceId)
    {
        return null;
    }
}
