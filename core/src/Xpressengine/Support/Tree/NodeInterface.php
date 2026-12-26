<?php

/**
 * Interface NodeInterface
 *
 * @category    Support
 * @package     Xpressengine\Support\Tree
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\Tree;

use Illuminate\Support\Collection;

/**
 * Interface NodeInterface
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TNode of NodeInterface = NodeInterface
 */
interface NodeInterface
{
    /**
     * Get the unique identifier for the node
     *
     * @return string|int
     */
    public function getNodeIdentifier();

    /**
     * Get the unique identifier name for the node
     *
     * @return string
     */
    public function getNodeIdentifierName();

    /**
     * Get the parent identifier for the node
     *
     * @return string|int|null
     */
    public function getParentNodeIdentifier();

    /**
     * Set parent node
     *
     * @param NodeInterface<TNode> $node parent node
     *
     * @return void
     */
    public function setParent(NodeInterface $node);

    /**
     * Return the parent node or null
     *
     * @return NodeInterface<TNode>|null
     */
    public function getParent();

    /**
     * Add child node
     *
     * @param TNode $node child node
     *
     * @return void
     */
    public function addChild(NodeInterface $node);

    /**
     * Return the child node items or empty array
     *
     * @return array<array-key, TNode>|Collection<array-key, TNode>
     */
    public function getChildren();

    /**
     * Set child nodes
     *
     * @param iterable<TNode> $children children node interfaces
     *
     * @return void
     */
    public function setChildren($children = []);

    /**
     * Check having child and return the boolean result.
     *
     * @return bool
     */
    public function hasChild();

    /**
     * get breadcrumbs
     *
     * @return array|Collection
     */
    public function getBreadcrumbs();

    /**
     * Get the order key name for model
     *
     * @return string
     */
    public function getOrderKeyName();
}
