<?php

/**
 * Class AbstractTheme
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Theme\Constructs;

use Illuminate\Contracts\Support\Renderable;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Device\Concerns\DeviceSupport;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;

/**
 * Class AbstractTheme
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractTheme implements ComponentInterface, Renderable
{
    use ComponentTrait;
    use DeviceSupport;

    protected ?ConfigEntity $config = null;

    public function __construct(?ConfigEntity $config = null)
    {
        $this->config = $config;
        $this->init();
    }

    public static function getTitle()
    {
        return static::getComponentInfo('name');
    }

    public static function getDescription()
    {
        return static::getComponentInfo('description');
    }

    public static function getScreenshot()
    {
        $screenshot = static::getComponentInfo('screenshot');

        if ($screenshot === null) {
            return null;
        }

        return asset($screenshot);
    }

    public static function hasSetting()
    {
        return true;
    }

    /**
     * @return array<array-key, string>
     */
    public function getEditFiles()
    {
        return [];
    }

    abstract public function render();

    public function renderSetting(?ConfigEntity $configEntity = null)
    {
        return '';
    }

    public function resolveSetting(array $config)
    {
        return $config;
    }

    public function setting(): ?ConfigEntity
    {
        return $this->config;
    }

    public function setSetting(ConfigEntity $configEntity): void
    {
        if ($this->config !== $configEntity) {
            $this->config = $configEntity;
            $this->init();
        }
    }

    protected function init(): void
    {
    }
}
