<?php

/**
 * Class CategoryServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Category\EventListener as CategoryEventListener;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerCategoryHandler();
    }

    public function boot(): void
    {
        $this->setRepositoryModels();
        $this->subscribeCategoryEvents();
    }

    private function registerCategoryHandler(): void
    {
        $this->app->singleton(
            CategoryHandler::class,
            function (Application $app): CategoryHandler {
                $proxyClass = $app->make(InterceptionHandler::class)->proxy(
                    targetClass: CategoryHandler::class,
                    alias: 'XeCategory',
                );

                return new $proxyClass(
                    $app->make(CategoryRepository::class),
                    $app->make(CategoryItemRepository::class),
                );
            },
        );

        $this->app->alias(CategoryHandler::class, 'xe.category');
    }

    private function setRepositoryModels(): void
    {
        CategoryItemRepository::setCategoryModelProvider(function () {
            return CategoryRepository::getModel();
        });

        CategoryRepository::setModel(Category::class);
        CategoryItemRepository::setModel(CategoryItem::class);
    }

    private function subscribeCategoryEvents(): void
    {
        $this->app->make(Dispatcher::class)->subscribe(CategoryEventListener::class);
    }
}
