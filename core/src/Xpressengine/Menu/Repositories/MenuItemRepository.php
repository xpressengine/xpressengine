<?php

/**
 * Class MenuItemRepository
 *
 * @category    Menu
 * @package     Xpressengine\Menu\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu\Repositories;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Arr;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Support\EloquentRepositoryTrait;

/**
 * Class MenuItemRepository
 *
 * @method MenuItem|null find(string|int $id, array $columns = ["*"])
 * @method MenuItem findOrFail(string|int $id, array $columns = ["*"])
 * @method \Illuminate\Database\Eloquent\Collection<int, MenuItem> all(array $columns = ["*"])
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MenuItemRepository
{
    /** @use EloquentRepositoryTrait<MenuItem> */
    use EloquentRepositoryTrait {
        delete as traitDelete;
    }

    /**
     * Limit count of retry for ID duplicated
     *
     * @var int
     */
    public const int DUPLICATE_RETRY_CNT = 3;

    /**
     * IdentifierGenerator instance
     *
     * @var IdentifierGenerator
     */
    protected $generator;

    /**
     * Event dispatcher instance
     *
     * @var Dispatcher
     */
    protected $dispatcher;

    /**
     * Menu model class provider
     *
     * @var callable
     */
    protected static $provider;

    /**
     * MenuItemRepository constructor.
     *
     * @param IdentifierGenerator $generator IdentifierGenerator instance
     * @param Dispatcher $dispatcher Event dispatcher instance
     */
    public function __construct(IdentifierGenerator $generator, Dispatcher $dispatcher)
    {
        $this->generator = $generator;
        $this->dispatcher = $dispatcher;
    }

    /**
     * Create menu item
     *
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function create(array $attributes = [])
    {
        $model = $this->createModel();
        $model->fill($attributes);

        $retryCount = 0;

        while (true) {
            try {
                $model->{$model->getKeyName()} = $this->generator->generateId();
                $model->save();

                $model->ancestors()->attach($model->getKey(), [$model->getDepthName() => 0]);

                $this->dispatcher->dispatch('xe.menu.menuitem.created', $model);

                break;
            } catch (QueryException $e) {
                ++$retryCount;

                if ($retryCount >= static::DUPLICATE_RETRY_CNT || $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }

        return $model;
    }

    /**
     * Delete a menu item
     *
     * @param MenuItem $item menu item
     *
     * @return bool|null
     *
     * @throws Exception
     */
    public function delete(MenuItem $item)
    {
        $item->ancestors(false)->detach();

        $deleted = $this->traitDelete($item);
        $this->dispatcher->dispatch('xe.menu.menuitem.deleted', $item);

        return $deleted;
    }

    /**
     * Get menu item list by primary keys
     *
     * @param array $ids identifier list
     * @param string|array $with relation name
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, MenuItem>
     */
    public function fetchIn(array $ids, $with = [])
    {
        return $this->query()->with($with)->whereIn('id', $ids)->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, MenuItem>
     */
    public function fetchByUrl(string $url, array $with = [])
    {
        $parsedUrl = parse_url($url);
        $currentHost = Arr::get($parsedUrl, 'host', '');
        $urlPath = str_replace_first('/', '', Arr::get($parsedUrl, 'path', ''));

        parse_str(Arr::get($parsedUrl, 'query', ''), $urlQueries);

        $menuItems = $this->fetchByUrlPath($urlPath, $with)
            ->transform(static function (MenuItem $menuItem) use ($currentHost) {
                $parsedMenuItemUrl = parse_url($menuItem->url);
                $menuItemHost = Arr::get($parsedMenuItemUrl, 'host', '');
                $menuItemUrlPath = Arr::get($parsedMenuItemUrl, 'path', '');

                // Skip external URLs (different domain direct link)
                if ($menuItemHost !== '' && $currentHost !== $menuItemHost) {
                    $menuItemUrlPath = null;
                } elseif ($menuItemUrlPath !== '' && $menuItemUrlPath[0] === '/') {
                    $menuItemUrlPath = str_replace_first('/', '', $menuItemUrlPath);
                }

                parse_str(Arr::get($parsedMenuItemUrl, 'query', ''), $menuItemUrlQueries);

                $menuItem->setAttribute('url_path', $menuItemUrlPath);
                $menuItem->setAttribute('url_queries', $menuItemUrlQueries);

                return $menuItem;
            })
            ->filter(static function (MenuItem $menuItem) use ($urlPath, $urlQueries) {
                if ($menuItem->url_path === null) {
                    return false;
                }

                $arrayDiff = array_diff_assoc($menuItem->url_queries, $urlQueries);

                return $urlPath === $menuItem->url_path && blank($arrayDiff);
            });

        $containedUrlMenuItems = $menuItems->filter(
            static function (MenuItem $menuItem) use ($urlPath, $urlQueries) {
                if ($menuItem->url_path === null) {
                    return false;
                }

                $arrayDiff = array_diff_assoc($urlQueries, $menuItem->url_queries);

                return $urlPath === $menuItem->url_path && blank($arrayDiff);
            },
        );

        return $containedUrlMenuItems->isNotEmpty() === true ? $containedUrlMenuItems : $menuItems;
    }

    /**
     * The name of Menu model class
     *
     * @return string
     */
    public static function getModel()
    {
        $menuModel = static::provideMenuModel();

        return $menuModel::getItemModel();
    }

    /**
     * Set the name of Menu model
     *
     * @param string $model model class
     *
     * @return void
     */
    public static function setModel($model)
    {
        $menuModel = static::provideMenuModel();
        $menuModel::setItemModel($model);

        static::setAggregator($menuModel);
    }

    /**
     * Set menu model class provider
     *
     * @param callable $provider callable
     *
     * @return void
     */
    public static function setMenuModelProvider(callable $provider)
    {
        static::$provider = $provider;
    }

    /**
     * Provide menu model class
     *
     * @return string
     */
    public static function provideMenuModel()
    {
        return call_user_func(static::$provider);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, MenuItem>
     */
    protected function fetchByUrlPath(string $urlPath, array $with = [])
    {
        return $this->query()->with($with)->where('url', 'like', $urlPath.'%')->get();
    }

    /**
     * Set aggregator to model
     *
     * @param string $aggregator aggregator class
     *
     * @return void
     */
    protected static function setAggregator(string $aggregator)
    {
        $model = static::getModel();
        $model::setAggregatorModel($aggregator);
    }
}
