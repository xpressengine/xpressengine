<?php

/**
 * Interface CommandInterface
 *
 * @category    Media
 * @package     Xpressengine\Media\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Commands;

use Xpressengine\Media\Coordinators\Dimension;

/**
 * Interface CommandInterface
 *
 * command 기능을 정의
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface CommandInterface
{
    /**
     * Specific command name
     *
     * @return string
     */
    public function getName();

    /**
     * Executed command method name
     *
     * @return string
     */
    public function getMethod();

    /**
     * Set a dimension
     *
     * @param Dimension $dimension Dimension interface
     *
     * @return void
     */
    public function setDimension(Dimension $dimension);

    /**
     * Set origin dimension
     *
     * @param Dimension $dimension dimension instance
     *
     * @return void
     */
    public function setOriginDimension(Dimension $dimension);

    /**
     * Get a dimension
     *
     * @return Dimension
     */
    public function getDimension();

    /**
     * Get origin dimension
     *
     * @return Dimension
     */
    public function getOriginDimension();

    /**
     * Arguments of executed method
     *
     * @return array
     */
    public function getExecArgs();
}
