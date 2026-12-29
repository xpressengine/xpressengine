<?php

/**
 * Class CropCommand
 *
 * @category    Media
 * @package     Xpressengine\Media\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Commands;

use Xpressengine\Media\Coordinators\Position;

/**
 * Class CropCommand
 *
 * crop 기능을 수행하는 command
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CropCommand extends AbstractCommand implements CommandInterface
{
    /**
     * Position instance
     *
     * @var Position|null
     */
    protected $position;

    /**
     * Specific command name
     *
     * @return string
     */
    public function getName()
    {
        return $this->getMethod();
    }

    /**
     * Executed command method name
     *
     * @return string
     */
    public function getMethod()
    {
        return 'crop';
    }

    /**
     * Arguments of executed method
     *
     * @return array
     */
    public function getExecArgs()
    {
        return [
            $this->dimension->getWidth(),
            $this->dimension->getHeight(),
            $this->position ? $this->position->getLeft() : 0,
            $this->position ? $this->position->getTop() : 0,
        ];
    }

    /**
     * Set a position object
     *
     * @param Position $position Position instance
     *
     * @return void
     */
    public function setPosition(Position $position)
    {
        $this->position = $position;
    }
}
