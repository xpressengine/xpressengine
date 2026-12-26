<?php

/**
 * Class TrashServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Plugins\Comment\Handler;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Trash\TrashManager;

/**
 * Class TrashServiceProvider
 *
 * 휴지통 서비스를 등록한다.
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TrashServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // comment 1.0.6 reads every trashed document from the shared table.
        // Guard removal before plugins register file, tag and counter side effects.
        $this->app->make('events')->listen('booting.plugins', static function ($plugins) {
            $comment = $plugins->getPlugin('comment');

            if ($comment && $comment->getVersion() === '1.0.6') {
                intercept(
                    Handler::class.'@remove',
                    'trash.comment.type',
                    static function ($next, $document) {
                        return $document->type === 'comment' ? $next($document) : false;
                    },
                );
            }
        });
    }

    public function register(): void
    {
        $this->app->singleton(
            TrashManager::class,
            function ($app) {
                return $this->createTrashManager($app);
            },
        );

        $this->app->alias(
            TrashManager::class,
            'xe.trash',
        );
    }

    /**
     * 인터셉션 프록시가 적용된 TrashManager 인스턴스를 생성한다.
     *
     * TrashManager는 전역 레지스트리와 데이터베이스 연결을 함께 사용하므로
     * Provider에서 생성 경계를 고정해 컨테이너가 항상 동일한 구성의 싱글톤을 제공하게 한다.
     */
    private function createTrashManager(Application $app): TrashManager
    {
        $proxyClass = $app->make(InterceptionHandler::class)->proxy(
            TrashManager::class,
            'Trash',
        );

        return new $proxyClass(
            $app->make(RegisterContainer::class),
            $app->make(DatabaseHandler::class)->connection(),
        );
    }
}
