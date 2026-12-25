<?php

/**
 * Class KeygenBindServiceProvider
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Keygen\Providers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Foundation\Application;
use Xpressengine\Keygen\Keygen;

/**
 * Class KeygenBindServiceProvider
 *
 * Keygen 서비스를 지연 로딩 가능한 컨테이너 바인딩으로 등록한다.
 *
 * [하위 호환]
 * - `xe.keygen` 문자열 접근은 기존 코드와 외부 패키지를 위해 남겨둔다.
 * - 새 코드에서는 `Keygen::class` 기반 주입을 우선한다.
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class KeygenBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * @var array<class-string, string> class binding => legacy container alias
     */
    private array $aliasMap = [
        Keygen::class => 'xe.keygen',
    ];

    /**
     * Keygen 바인딩 등록 진입점이다.
     *
     * 실제 바인딩 작업은 내부 헬퍼로 분리해 register()는 흐름만 드러낸다.
     */
    public function register(): void
    {
        $this->registerKeygen();
        $this->registerAliases();
    }

    /**
     * 이 프로바이더가 제공하는 서비스 식별자를 반환한다.
     *
     * Laravel은 이 목록을 기준으로 Keygen이 필요할 때만 프로바이더를 로드한다.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            Keygen::class,
            'xe.keygen',
        ];
    }

    /**
     * `config('xe.uid')`를 Keygen의 생성 정책으로 주입한다.
     */
    private function registerKeygen(): void
    {
        $this->app->singleton(
            Keygen::class,
            static function (Application $application): Keygen {
                $keyGenConfig = $application->make(Repository::class)->get('xe.uid', []);

                if (! is_array($keyGenConfig) || blank($keyGenConfig)) {
                    return new Keygen();
                }

                return new Keygen(
                    version: $keyGenConfig['version'] ?? null,
                    namespace: $keyGenConfig['namespace'] ?? null,
                );
            },
        );
    }

    /**
     * 문자열 기반 legacy 접근 경로를 유지한다.
     */
    private function registerAliases(): void
    {
        foreach ($this->aliasMap as $class => $alias) {
            $this->app->alias($class, $alias);
        }
    }
}
