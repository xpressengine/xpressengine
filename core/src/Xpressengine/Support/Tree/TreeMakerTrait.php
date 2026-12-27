<?php

/**
 * Trait TreeMakerTrait
 *
 * @category    Support
 * @package     Xpressengine\Support\Tree
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\Tree;

/**
 * Trait TreeMakerTrait
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait TreeMakerTrait
{
    /**
     * Make Tree instance
     *
     * @param iterable<NodeInterface> $nodes node items
     *
     * @return Tree
     */
    protected function makeTree($nodes = [])
    {
        return Tree::make($nodes);
    }
}
