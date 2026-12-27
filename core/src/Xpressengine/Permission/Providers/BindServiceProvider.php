<?php

/**
 * Class BindServiceProvider
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Providers;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Foundation\Application;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\CacheDecorator;
use Xpressengine\Permission\Repositories\DatabaseRepository;
use Xpressengine\Permission\Repositories\MemoryDecorator;
use Xpressengine\Permission\Stores\InspectStore;

/**
 * Class BindServiceProvider
 *
 * 권한 처리기 바인딩을 앱 부팅 시점에 안정적으로 구성한다.
 *
 * [책임]
 * - PermissionHandler의 영속성 저장소를 환경별 정책에 따라 구성한다.
 * - 외부 모듈 호환성을 위해 별칭 바인딩까지 등록한다.
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class BindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * 레거시 코드에서 사용되는 PermissionHandler 접근 키.
     */
    private const string PERMISSION_HANDLER_ALIAS = 'xe.permission';

    /**
     * 컨테이너 별칭 매핑.
     *
     * 키: 실제 바인딩 클래스
     * 값: 외부 노출 별칭
     *
     * @var array<class-string, string>
     */
    private const array ALIAS_MAP = [
        PermissionHandler::class => self::PERMISSION_HANDLER_ALIAS,
    ];

    /**
     * 서비스 컨테이너의 지연 바인딩을 구성한다.
     */
    public function register(): void
    {
        $this->registerInspectStore();
        $this->registerPermissionHandler();
        $this->registerAliases();
    }

    /**
     * 이 프로바이더가 제공하는 바인딩 목록.
     * 게이트웨이에서 지연 로딩 후보를 빠르게 조회할 수 있게 한다.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            PermissionHandler::class,
            self::PERMISSION_HANDLER_ALIAS,
        ];
    }

    /**
     * 권한 검사기 매핑 스토어를 싱글톤으로 공유한다.
     */
    private function registerInspectStore(): void
    {
        $this->app->singleton(
            InspectStore::class,
        );
    }

    /**
     * PermissionHandler를 앱별 저장소 정책으로 구성해 싱글톤 바인딩한다.
     */
    private function registerPermissionHandler(): void
    {
        $this->app->singleton(
            abstract: PermissionHandler::class,
            concrete: function (Application $application): PermissionHandler {
                $repository = new DatabaseRepository(
                    $application['xe.db']->connection(),
                );

                // 캐시 스토어가 허용되는 환경이면 Repository를 캐시 데코레이터로 감싸
                // 요청을 넘어서는 반복 조회의 I/O 비용을 줄인다.
                if ($this->isCacheEnabled()) {
                    $repository = new CacheDecorator(
                        $repository,
                        $application['cache.store'],
                    );
                }

                // 요청 생명주기 안에서는 최종 Repository 호출 자체를 메모리로 재사용한다.
                // 쓰기 작업은 메모리 캐시를 먼저 비우고 내부 Repository의 영속 캐시 무효화로 이어진다.
                return new PermissionHandler(
                    new MemoryDecorator($repository),
                );
            },
        );
    }

    /**
     * 캐시 사용 여부를 런타임 정책으로 해석한다.
     *
     * 기본값은 운영 환경에서 캐시 사용, 디버그 환경에서는 비활성화로 둔다.
     */
    private function isCacheEnabled(): bool
    {
        $isDebugEnabled = (bool) value(config('app.debug'));
        $cacheEnabled = (bool) value(config('xe.cache.permission'));

        if (! $cacheEnabled) {
            return ! $isDebugEnabled;
        }

        return true;
    }

    /**
     * 인터페이스/호출부에서 사용하는 별칭을 컨테이너에 등록한다.
     */
    private function registerAliases(): void
    {
        foreach (self::ALIAS_MAP as $class => $alias) {
            $this->app->alias(
                abstract: $class,
                alias: $alias,
            );
        }
    }
}
