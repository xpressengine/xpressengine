<?php

/**
 * Class UIObjectEventServiceProvider
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Providers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Xpressengine\UIObject\Blade\UIObjectBladeBridge;

/**
 * Class UIObjectEventServiceProvider
 *
 * UIObject 관련 이벤트 구독자(Subscriber)를 등록하는 서비스 프로바이더다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectEventServiceProvider extends ServiceProvider
{
    /**
     * 등록할 Event Subscriber 목록.
     *
     * @var array<int, class-string>
     */
    private array $subscribers = [
        UIObjectBladeBridge::class,
    ];

    /**
     * UIObject 도메인 Event Subscriber를 등록한다.
     */
    public function boot(): void
    {
        foreach ($this->subscribers as $subscriber) {
            $this->app->make(Dispatcher::class)->subscribe($subscriber);
        }
    }
}
