<?php

/**
 * Class Redirector
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter;

use Illuminate\Routing\Redirector as BaseRedirector;
use Illuminate\Session\Store;
use ReflectionProperty;

/**
 * Class Redirector
 *
 * XE 전용 redirect 응답 객체를 생성하고 요청/세션 경계를 유지한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Redirector extends BaseRedirector
{
    /**
     * XE RedirectResponse를 생성하고 session/request context를 주입한다.
     *
     * Laravel 기본 redirect 응답 대신 XE 전용 응답을 반환해야 JSON redirect 변환과
     * presenter data 병합 규칙이 유지된다.
     *
     * @param array<string, mixed> $headers
     */
    public function createRedirect($path, $status, $headers): RedirectResponse
    {
        $redirectResponse = new RedirectResponse(
            $path,
            $status,
            $headers,
        );

        $session = $this->resolveSession();

        if ($session !== null) {
            $redirectResponse->setSession(
                $session,
            );
        }

        $redirectResponse->setRequest(
            $this->generator->getRequest(),
        );

        return $redirectResponse;
    }

    /**
     * Laravel Redirector 내부 session 상태를 안전하게 읽어 XE RedirectResponse에 전달한다.
     */
    private function resolveSession(): ?Store
    {
        $sessionProperty = new ReflectionProperty(
            BaseRedirector::class,
            'session',
        );

        if ($sessionProperty->isInitialized($this) === false) {
            return null;
        }

        $session = $sessionProperty->getValue($this);

        return $session instanceof Store ? $session : null;
    }
}
