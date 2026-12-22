<?php

/**
 * CategoryServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Providers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Category\EventListener;
use Xpressengine\Category\Models\Category;
use Xpressengine\Category\Models\CategoryItem;
use Xpressengine\Category\Repositories\CategoryItemRepository;
use Xpressengine\Category\Repositories\CategoryRepository;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class CategoryServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class CategoryServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        CategoryRepository::setModel(Category::class);
        CategoryItemRepository::setCategoryModelProvider([
            CategoryRepository::class,
            'getModel',
        ]);
        CategoryItemRepository::setModel(CategoryItem::class);

        $this->app[Dispatcher::class]->subscribe(EventListener::class);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(CategoryHandler::class, function ($app) {
            return $this->createCategoryHandler($app);
        });

        $this->app->alias(CategoryHandler::class, 'xe.category');
    }

    private function createCategoryHandler(Application $app): CategoryHandler
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(CategoryHandler::class, 'XeCategory');

        return new $proxyClass($app[CategoryRepository::class], $app[CategoryItemRepository::class]);
    }
}
