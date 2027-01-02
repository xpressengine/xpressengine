<?php

/**
 * Class AppServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Console\Commands\Storage\ProtectBoardAttachments;
use App\Listeners\BoardKeywordSearch;
use App\Listeners\PluginPagination;
use App\Storage\BoardAttachmentAccess;
use Carbon\Carbon;
use Illuminate\Auth\Events\Login;
use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ThemeView;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Foundation\Operations\OperationErrorClassifier;
use Xpressengine\Media\Models\Image;
use Xpressengine\Storage\Policies\AttachmentAccess;

/**
 * Class AppServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AppServiceProvider extends ServiceProvider
{
    private const string LOGIN_LOG_TABLE = 'user_login_log';

    public function register(): void
    {
        $this->registerLoginLogListener();

        $this->app->singleton(
            OperationErrorClassifier::class,
            function () {
                return new OperationErrorClassifier;
            },
        );
    }

    public function boot(): void
    {
        Paginator::useBootstrapThree();
        Blade::withoutDoubleEncoding();
        View::composer('together.Components.Theme.views.frame', $this->prepareTogetherImages(...));

        $this->app->make('events')->listen('booted.plugins', function (): void {
            $container = $this->app->make(Container::class);

            if ($container->isAlias('xe.comment')) {
                intercept('XeComment@getItems', 'xe.comment.pagination', PluginPagination::comments(...));
            }

            if ($this->app->bound('xe.board.config')) {
                $this->app->bind(AttachmentAccess::class, BoardAttachmentAccess::class);

                if ($container->isAlias('xe.board.service')) {
                    intercept(
                        $container->getAlias('xe.board.service').'@getItems',
                        'xe.board.pagination',
                        PluginPagination::board(...),
                    );
                }

                if ($container->isAlias('xe.board.handler')) {
                    intercept(
                        $container->getAlias('xe.board.handler').'@makeWhere',
                        'xe.board.literal-search',
                        BoardKeywordSearch::apply(...),
                    );
                }

                if ($this->app->runningInConsole()) {
                    $this->commands([ProtectBoardAttachments::class]);
                }
            }
        });
    }

    /**
     * Older Together views call url() directly on Image::find(). Keep persisted settings intact.
     */
    private function prepareTogetherImages(ThemeView $view): void
    {
        $config = $view->getData()['config'];
        $header = $config->get('headerImage.id');
        $logo = $config->get('logoType', 'text') === 'text' ? null : $config->get('logoImage.id');
        $ids = array_filter([$header, $logo]);
        $found = $ids === [] ? [] : Image::query()->whereKey($ids)->pluck('id')->all();
        $missingHeader = $header && ! in_array($header, $found, true);
        $missingLogo = $config->get('logoType', 'text') !== 'text' && ! in_array($logo, $found, true);

        if ($missingHeader || $missingLogo) {
            $settings = $config->get(null);

            if ($missingHeader) {
                unset($settings['headerImage']);
            }

            if ($missingLogo) {
                $settings['logoType'] = 'text';
            }

            $view->with('config', new ConfigEntity(['vars' => json_encode($settings, JSON_THROW_ON_ERROR)]));
        }
    }

    private function registerLoginLogListener(): void
    {
        // Bind once to the dispatcher, including when the auth singleton is rebuilt.
        $this->app->make('events')->listen(Login::class, function (Login $event) {
            $this->recordLoginLog($this->app, $event);
        });
    }

    /**
     * @param Application $app
     */
    private function recordLoginLog($app, Login $event): void
    {
        if (! $this->hasLoginLogTable($app)) {
            return;
        }

        $app->make('db')->table(self::LOGIN_LOG_TABLE)->insert([
            'user_id' => $event->user->getAuthIdentifier(),
            'user_agent' => $app->make('request')->userAgent(),
            'ip' => $app->make('request')->ip(),
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * @param Application $app
     */
    private function hasLoginLogTable($app): bool
    {
        return $app->make('db')->connection()->getSchemaBuilder()->hasTable(self::LOGIN_LOG_TABLE);
    }
}
