<?php

/**
 * Class EditorServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class EditorServiceProvider
 *
 * Editor 도메인의 세부 Provider를 등록하는 진입점이다.
 *
 * - 기존 `EditorServiceProvider` 공개 등록 지점은 유지한다.
 * - 실제 바인딩, 컴포넌트, 이벤트, 정책, 섹션 책임은 전용 Provider로 분리한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorServiceProvider extends ServiceProvider
{
    /**
     * Editor 바인딩, 컴포넌트, 이벤트, 정책, 섹션 Provider를 등록한다.
     */
    public function register(): void
    {
        foreach ($this->providers() as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * @return array<int, class-string<ServiceProvider>>
     */
    private function providers(): array
    {
        return [
            EditorBindServiceProvider::class,
            EditorComponentServiceProvider::class,
            EditorEventServiceProvider::class,
            EditorPolicyServiceProvider::class,
            EditorSectionServiceProvider::class,
        ];
    }
}
