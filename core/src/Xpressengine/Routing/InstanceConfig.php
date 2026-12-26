<?php

/**
 * Class InstanceConfig
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Routing;

use Illuminate\Support\Arr;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Support\Singleton;

/**
 * Class InstanceConfig
 *
 * @category    Routing
 * @package     Xpressengine\Routing
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InstanceConfig extends Singleton
{
    /**
     * @var string|null $theme
     */
    private $theme;

    /**
     * @var string|null $instanceId
     */
    private $instanceId;

    /**
     * @var array $selectedInstanceIds
     */
    private $selectedInstanceIds = [];

    /**
     * @var string|null $url
     */
    private $url;

    /**
     * @var string|null $module
     */
    private $module;

    /**
     * @var MenuItem|null $menuItem
     */
    private $menuItem;

    /**
     * 이전 요청의 메뉴와 테마를 다음 라우트에서 사용하지 않는다.
     */
    public function reset(): void
    {
        $this->theme = null;
        $this->instanceId = null;
        $this->selectedInstanceIds = [];
        $this->url = null;
        $this->module = null;
        $this->menuItem = null;
    }

    /**
     * Get theme component id
     *
     * @return string|null
     */
    public function getTheme()
    {
        return $this->theme;
    }

    /**
     * Set theme component id
     *
     * @param string $theme theme of instanceRoute
     *
     * @return void
     */
    public function setTheme(string $theme)
    {
        $this->theme = $theme;
    }

    /**
     * Get instance id
     *
     * @return string|null
     */
    public function getInstanceId()
    {
        return $this->instanceId;
    }

    /**
     * Set instance id
     *
     * @param string $instanceId instance id
     *
     * @return void
     */
    public function setInstanceId(string $instanceId)
    {
        $this->instanceId = $instanceId;
    }

    /**
     * Get first url segment
     *
     * @return string|null
     */
    public function getUrl()
    {
        return $this->url;
    }

    /**
     * Set first url segment
     *
     * @param string $url url of instanceRoute
     *
     * @return void
     */
    public function setUrl(string $url)
    {
        $this->url = $url;
    }

    /**
     * Get module id
     *
     * @return string|null
     */
    public function getModule()
    {
        return $this->module;
    }

    /**
     * Set module id
     *
     * @param string $module module id
     *
     * @return void
     */
    public function setModule(string $module)
    {
        $this->module = $module;
    }

    /**
     * Get menu item instance
     *
     * @return MenuItem|null
     */
    public function getMenuItem()
    {
        return $this->menuItem;
    }

    /**
     * Set menu item instance
     *
     * @param MenuItem $item menu item instance
     *
     * @return void
     */
    public function setMenuItem(MenuItem $item)
    {
        $this->menuItem = $item;
    }

    /**
     * @return array
     */
    public function getSelectedInstanceIds()
    {
        return $this->selectedInstanceIds;
    }

    /**
     * @param array|string $selectedInstanceId
     *
     * @return void
     */
    public function addSelectedInstanceId($selectedInstanceId)
    {
        $selectedInstanceId = is_array($selectedInstanceId) ? $selectedInstanceId : [$selectedInstanceId];
        $this->selectedInstanceIds = array_unique(array_merge(
            $this->selectedInstanceIds,
            $selectedInstanceId,
        ));
    }

    /**
     * @param array|string $selectedInstanceId
     *
     * @return void
     */
    public function removeSelectedInstanceId($selectedInstanceId)
    {
        $selectedInstanceIds = is_array($selectedInstanceId) ? $selectedInstanceId : [$selectedInstanceId];

        $this->selectedInstanceIds = Arr::where(
            $this->selectedInstanceIds,
            static function ($selectedInstanceId) use ($selectedInstanceIds) {
                return in_array($selectedInstanceId, $selectedInstanceIds, true) === false;
            },
        );
    }
}
