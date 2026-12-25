<?php

/**
 * Class Position
 *
 * @category    Media
 * @package     Xpressengine\Media\Coordinators
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Coordinators;

/**
 * Class Position
 *
 * 좌표 지정 객체
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Position
{
    /**
     * top position
     *
     * @var int
     */
    protected $top;

    /**
     * left position
     *
     * @var int
     */
    protected $left;

    /**
     * Constructor
     *
     * @param int $top top position
     * @param int $left left position
     */
    public function __construct($top, $left)
    {
        $this->top = $top;
        $this->left = $left;
    }

    /**
     * top position
     *
     * @return int
     */
    public function getTop()
    {
        return $this->top;
    }

    /**
     * left position
     *
     * @return int
     */
    public function getLeft()
    {
        return $this->left;
    }
}
