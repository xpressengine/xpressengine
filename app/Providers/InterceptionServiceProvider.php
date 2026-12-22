<?php
/**
 * InterceptionServiceProvider.php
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
use Xpressengine\Interception\AdvisorCollection;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loader\FileLoader;
use Xpressengine\Interception\Proxy\Pass\ClassPass;
use Xpressengine\Interception\Proxy\Pass\MethodDefinitionPass;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * 인터셉션 핸들러와 프록시 생성기를 애플리케이션 컨테이너에 연결한다.
 *
 * [책임과 범위]
 * - InterceptionHandler를 클래스 기반 싱글톤으로 등록한다.
 * - 프록시 파일 저장 위치와 debug 모드 기반 로더 설정을 한곳에서 구성한다.
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class InterceptionServiceProvider extends ServiceProvider
{
    /**
     * 인터셉션 서비스를 컨테이너에 등록한다.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(InterceptionHandler::class, function ($app) {
            return $this->createInterceptionHandler($app);
        });

        $this->app->alias(InterceptionHandler::class, 'xe.interception');
    }

    /**
     * advisor 저장소와 프록시 생성기를 조립해 인터셉션 실행 진입점을 생성한다.
     *
     * InterceptionHandler는 런타임에 등록되는 advice와 프록시 클래스를 함께 다루므로
     * Provider에서 생성 경계를 고정해 컨테이너가 항상 같은 구성의 싱글톤을 제공하게 한다.
     *
     * @param  Application  $app
     * @return InterceptionHandler
     */
    private function createInterceptionHandler(Application $app): InterceptionHandler
    {
        return new InterceptionHandler(
            new AdvisorCollection(),
            $this->createProxyGenerator($app)
        );
    }

    /**
     * 프록시 클래스 생성에 필요한 로더와 변환 단계를 구성한다.
     *
     * @param  Application  $app
     * @return ProxyGenerator
     */
    private function createProxyGenerator(Application $app): ProxyGenerator
    {
        $isDebugMode = $app['config']->get('app.debug') === true;

        return new ProxyGenerator(
            new FileLoader(
                $app['path.proxies'],
                $isDebugMode
            ),
            [
                new ClassPass(),
                new MethodDefinitionPass(),
            ]
        );
    }
}
