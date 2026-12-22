<?php

/**
 * TrashServiceProvider.php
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

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Trash\TrashManager;

/**
 * 휴지통 도메인 서비스를 컨테이너와 관리자 메뉴에 연결한다.
 *
 * [책임과 범위]
 * - TrashManager를 클래스 기반 싱글톤으로 등록하고 기존 `xe.trash` 접근은 alias로만 유지한다.
 * - 관리자 메뉴에 휴지통 관리 화면 진입점을 추가한다.
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class TrashServiceProvider extends ServiceProvider
{
    /**
     * 서비스 부팅 이후 휴지통 관리 메뉴를 관리자 메뉴에 연결한다.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerManageMenu();

        // comment 1.0.6 reads every trashed document from the shared table.
        // Guard removal before plugins register file, tag and counter side effects.
        $this->app['events']->listen('booting.plugins', static function ($plugins) {
            $comment = $plugins->getPlugin('comment');

            if ($comment && $comment->getVersion() === '1.0.6') {
                intercept(
                    \Xpressengine\Plugins\Comment\Handler::class.'@remove',
                    'trash.comment.type',
                    static function ($next, $document) {
                        return $document->type === 'comment' ? $next($document) : false;
                    },
                );
            }
        });
    }

    /**
     * 휴지통 도메인 서비스의 컨테이너 바인딩을 등록한다.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(TrashManager::class, function ($app) {
            return $this->createTrashManager($app);
        });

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
     *
     * @param Application $app
     * @return TrashManager
     */
    private function createTrashManager(Application $app): TrashManager
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(
            TrashManager::class,
            'Trash',
        );

        return new $proxyClass(
            $app[RegisterContainer::class],
            $app[DatabaseHandler::class]->connection(),
        );
    }

    /**
     * 관리자 메뉴 구성 과정에 휴지통 관리 메뉴를 추가한다.
     *
     * @return void
     */
    private function registerManageMenu()
    {
        intercept(
            'XeSettings@getManageMenu',
            ['trash.managemenu' => ['before' => 'manage.sort']],
            function ($target) {
                $menu = $target();

                $menu['contents']['submenu']['trash'] = [
                    'title' => xe_trans('xe::trash').' '.xe_trans('xe::manage'),
                    'description' => '',
                    'link' => route('manage.trash.index'),

                ];

                return $menu;
            },
        );
    }
}
