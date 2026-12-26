<?php

/**
 * Class Node
 *
 * @category    Support
 * @package     Xpressengine\Support\Tree
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\Tree;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection as SupportCollection;
use Xpressengine\Database\Eloquent\DynamicModel;

/**
 * Class Node
 *
 * @implements NodeInterface<static>
 *
 * Relations
 * @property Collection<int, static> $ancestors
 * @property Collection<int, static> $descendants
 * @property Aggregator $aggregator
 * @property \Illuminate\Database\Eloquent\Relations\Pivot $pivot
 *
 * @category    Support
 * @package     Xpressengine\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class Node extends DynamicModel implements NodeInterface
{
    use TreeMakerTrait;

    /**
     * @var NodeInterface<static>|null
     */
    protected $parent;

    /**
     * children collection of model
     *
     * @var Collection<array-key, static>|null
     */
    protected $children;

    /**
     * Aggregator relationship
     *
     * @return BelongsTo
     */
    public function aggregator()
    {
        return $this->belongsTo($this->getAggregatorModel(), $this->getAggregatorKeyName());
    }

    /**
     * Ancestors relationship
     *
     * @param bool $without without self node when value is true
     *
     * @return BelongsToMany
     */
    public function ancestors($without = true)
    {
        $relation = $this->belongsToMany(
            static::class,
            $this->getClosureTable(),
            $this->getDescendantName(),
            $this->getAncestorName(),
        )->withPivot($this->getDepthName());

        if ($without) {
            $relation->wherePivot($this->getDepthName(), '!=', 0);
        }

        return $relation;
    }

    /**
     * Descendants relationship
     *
     * @param bool $without without self node when value is true
     *
     * @return BelongsToMany
     */
    public function descendants($without = true)
    {
        $relation = $this->belongsToMany(
            static::class,
            $this->getClosureTable(),
            $this->getAncestorName(),
            $this->getDescendantName(),
        )->withPivot($this->getDepthName());

        if ($without) {
            $relation->wherePivot($this->getDepthName(), '!=', 0);
        }

        return $relation;
    }

    /**
     * Get the unique identifier for the node
     *
     * @return string|int
     */
    public function getNodeIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Get the unique identifier name for the node
     *
     * @return string
     */
    public function getNodeIdentifierName()
    {
        return $this->getKeyName();
    }

    /**
     * Get the parent identifier for the node
     *
     * @return string|int|null
     */
    public function getParentNodeIdentifier()
    {
        return $this->{$this->getParentIdName()};
    }

    /**
     * Get a model's parent node
     *
     * @return NodeInterface<static>|null
     */
    public function getParent()
    {
        if (! $this->parent && $this->ancestors->isNotEmpty()) {
            $this->parent = $this->ancestors->first(function ($model, $i) {
                return $model->pivot->{$this->getDepthName()} == 1;
            });
        }

        return $this->parent;
    }

    /**
     * Set parent node
     *
     * @param NodeInterface<static> $node parent node
     *
     * @return void
     */
    public function setParent(NodeInterface $node)
    {
        $this->parent = $node;
    }

    /**
     * Get a children collection of model
     *
     * @return Collection<array-key, static>
     */
    public function getChildren()
    {
        if (! $this->children) {
            $this->getDescendantTree(true);
        }

        return $this->children;
    }

    /**
     * Set child nodes
     *
     * @param iterable<static> $children children node interfaces
     *
     * @return void
     */
    public function setChildren($children = [])
    {
        $this->children = Collection::make($children);
    }

    /**
     * Add child node
     *
     * @param static $node child node
     *
     * @return void
     */
    public function addChild(NodeInterface $node)
    {
        $this->children()->put($node->getNodeIdentifier(), $node);
    }

    /**
     * Check having child and return the boolean result.
     *
     * @return bool
     */
    public function hasChild()
    {
        return $this->children()->count() > 0;
    }

    /**
     * Get a descendant tree collection of model
     *
     * @param bool $withSelf flag for descendant tree with self
     *
     * @return Tree
     */
    public function getDescendantTree($withSelf = false)
    {
        $nodes = $this->descendants->all();

        if ($withSelf) {
            $nodes = array_merge($nodes, [$this]);
        }

        return $this->makeTree($nodes);
    }

    /**
     * Returns a number of descendants
     *
     * @return int
     */
    public function getDescendantCount()
    {
        if ($this->relationLoaded('descendants')) {
            return count($this->descendants);
        }

        return $this->descendants()->newPivotStatement()
            ->where($this->getAncestorName(), $this->getKey())
            ->where($this->getDepthName(), '>', 0)
            ->count();
    }

    /**
     * Get the depth value of model
     *
     * @return int
     */
    public function getDepth()
    {
        return count($this->getBreadcrumbs()) - 1;
    }

    /**
     * Get node model for breadcrumbs
     *
     * @return Collection|SupportCollection
     */
    public function getBreadcrumbs()
    {
        if ($this->parent) {
            $breadcrumbs = $this->parent->getBreadcrumbs();

            if (is_array($breadcrumbs)) {
                $breadcrumbs = new Collection($breadcrumbs);
            }

            return $breadcrumbs->push($this);
        }

        return $this->ancestors->sort(function ($a, $b) {
            $aDepth = $a->pivot->{$this->getDepthName()};
            $bDepth = $b->pivot->{$this->getDepthName()};

            if ($aDepth == $bDepth) {
                return 0;
            }

            return $aDepth > $bDepth ? -1 : 1;
        })->push($this);
    }

    /**
     * Scope for get node items of root
     *
     * @param Builder $query query builder
     *
     * @return Builder
     */
    public function scopeRoots(Builder $query)
    {
        return $query->whereNull($this->getParentIdName())->orderBy(
            $this->getOrderKeyName(),
            'asc',
        );
    }

    /**
     * Scope for get node items of progenitor
     *
     * @param Builder $query query builder
     * @param Aggregator $aggregator category instance
     *
     * @return Builder
     */
    public function scopeProgenitors(Builder $query, $aggregator)
    {
        return $this->scopeRoots($query)->where(
            $this->getAggregatorKeyName(),
            $aggregator->getKey(),
        );
    }

    /**
     * Get the pivot table for model's hierarchy
     *
     * @return string
     */
    abstract public function getClosureTable();

    /**
     * Get the ancestor key name of pivot table
     *
     * @return string
     */
    abstract public function getAncestorName();

    /**
     * Get the descendant key name of pivot table
     *
     * @return string
     */
    abstract public function getDescendantName();

    /**
     * Get the depth key name of pivot table
     *
     * @return string
     */
    abstract public function getDepthName();

    /**
     * Get the parent key name for model
     *
     * @return string
     */
    abstract public function getParentIdName();

    /**
     * Get the aggregator model name for model
     *
     * @return string
     */
    abstract public function getAggregatorModel();

    /**
     * Get the aggregator key name for model
     *
     * @return string
     */
    abstract public function getAggregatorKeyName();

    /**
     * Returns children collection
     *
     * @return Collection
     */
    protected function children()
    {
        if (! $this->children) {
            $this->children = new Collection;
        }

        return $this->children;
    }
}
