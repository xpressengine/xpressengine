<?php

/**
 * Class StorageServiceProvider
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class StorageServiceProvider
 *
 * Storage 도메인의 하위 Provider를 등록하는 공개 진입점이다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageServiceProvider extends ServiceProvider
{
    /** @var list<class-string<ServiceProvider>> */
    private const array PROVIDERS = [
        StorageBindServiceProvider::class,
        StoragePolicyServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $providerClass) {
            $this->app->register($providerClass);
        }
    }
}
