<?php

/**
 * Class TagServiceProvider
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class TagServiceProvider
 *
 * Tag 도메인 Provider들을 하나의 진입점으로 묶어 등록한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagServiceProvider extends ServiceProvider
{
    /**
     * Tag 도메인 하위 provider 목록이다.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        TagBindServiceProvider::class,
    ];

    /**
     * Tag 도메인 하위 provider를 한 번에 등록한다.
     */
    public function register(): void
    {
        foreach (self::PROVIDERS as $providerClass) {
            $this->app->register($providerClass);
        }
    }
}
