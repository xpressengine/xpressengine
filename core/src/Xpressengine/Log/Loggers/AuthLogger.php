<?php

/**
 * Class AuthLogger
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Loggers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Xpressengine\Log\Loggers\Concerns\AbstractRequestLogger;
use Xpressengine\Log\Models\Log;

/**
 * 관리자 인증 동작(로그인/로그아웃)에 대한 로그를 기록한다.
 */
final class AuthLogger extends AbstractRequestLogger
{
    /**
     * 로그인 이벤트를 나타내는 내부 요약 타입 코드.
     */
    private const int LOGIN = 0;

    /**
     * 로그아웃 이벤트를 나타내는 내부 요약 타입 코드.
     */
    private const int LOGOUT = 1;

    /**
     * 인증 로거의 고정 식별자(type)를 반환한다.
     */
    public static function getLoggerId(): string
    {
        return 'auth';
    }

    /**
     * 관리 화면에서 노출할 인증 로거 타이틀을 반환한다.
     */
    public static function getLoggerTitle(): string
    {
        return '로그인';
    }

    /**
     * 로그인/로그아웃 이벤트 리스너를 등록한다.
     *
     * @throws BindingResolutionException
     */
    public function initLogger(Application $application): void
    {
        $dispatcher = $application->make(
            Dispatcher::class,
        );

        $dispatcher->listen(Login::class, function (): void {
            $resolvedSummary = $this->resolveSummary(self::LOGIN);

            $this->writeRequestLog(
                request(),
                $resolvedSummary,
            );
        });

        $dispatcher->listen(Logout::class, function (): void {
            $resolvedSummary = $this->resolveSummary(self::LOGOUT);

            $this->writeRequestLog(
                request(),
                $resolvedSummary,
            );
        });
    }

    /**
     * 인증 로그는 별도 상세 렌더링을 제공하지 않는다.
     */
    public function renderDetail(Log $log): ?string
    {
        return null;
    }

    /**
     * 인증 이벤트 타입을 감사 로그 요약 문자열로 변환한다.
     */
    private function resolveSummary(int $type): string
    {
        return $type === self::LOGIN ? '로그인' : '로그아웃';
    }
}
