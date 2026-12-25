<?php

/**
 * Class MediaLibraryProvider
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\MediaLibrary\MediaLibraryConfigHandler;

/**
 * Class MediaLibraryProvider
 *
 * MediaLibrary 도메인의 세부 Provider를 등록하는 진입점이다.
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryProvider extends ServiceProvider
{
    /**
     * bind 전용 provider를 등록한다.
     */
    public function register(): void
    {
        foreach ($this->providers() as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * 저장된 media library 설정을 현재 요청의 runtime config에 반영한다.
     */
    public function boot(MediaLibraryConfigHandler $mediaLibraryConfigHandler): void
    {
        $mediaLibraryConfigHandler->initializeRuntimeConfig();
    }

    private function providers(): array
    {
        return [
            MediaLibraryBindServiceProvider::class,
        ];
    }
}
