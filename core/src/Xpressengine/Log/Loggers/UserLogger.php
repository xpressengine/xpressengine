<?php

/**
 * Class UserLogger
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Loggers;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use SensitiveParameter;
use Stringable;
use Xpressengine\Log\Loggers\Concerns\AbstractRequestLogger;
use Xpressengine\Log\Models\Log;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class UserLogger
 *
 * 사용자(회원) 대상 관리 이벤트에 대한 로그를 기록한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Loggers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserLogger extends AbstractRequestLogger
{
    /**
     * 사용자 관리 라우트 이름을 감사 로그 요약 문구로 매핑한다.
     *
     * - key: 관리자 사용자 모듈의 라우트 이름
     * - value: 로그 목록/내보내기에서 노출할 요약 문구
     */
    private const array SUMMARY_BY_ROUTE = [
        'settings.user.index' => '회원목록 열람',
        'settings.user.edit' => '회원상세정보 열람',
        'settings.user.store' => '회원 추가',
        'settings.user.mail.add' => '회원 이메일 추가',
        'settings.user.mail.delete' => '회원 이메일 삭제',
        'settings.user.mail.confirm' => '회원 이메일 승인',
        'settings.user.update' => '회원정보 수정',
        'settings.user.destroy' => '회원정보 삭제',
    ];

    /**
     * 회원 수정 인터셉트 대상 메서드 식별자.
     */
    private const string USER_HANDLER_UPDATE_TARGET = 'Xpressengine\User\UserHandler@update';

    /**
     * 회원 수정 인터셉트 등록 키.
     */
    private const string USER_UPDATE_INTERCEPT_KEY = 'UserLogger::user.update';

    /**
     * 회원 로거의 고정 식별자(type)를 반환한다.
     */
    public static function getLoggerId(): string
    {
        return 'user';
    }

    /**
     * 관리 화면에서 노출할 회원 로거 타이틀을 반환한다.
     */
    public static function getLoggerTitle(): string
    {
        return '회원';
    }

    /**
     * 사용자 관리 요청 이벤트와 권한 변경 인터셉트를 초기화한다.
     *
     * @throws BindingResolutionException
     */
    public function initLogger(Application $application): void
    {
        $dispatcher = $application->make(Dispatcher::class);

        $dispatcher->listen(
            RequestHandled::class,
            function (RequestHandled $requestHandled): void {
                $routeSummary = $this->resolveRouteSummary($requestHandled->request) ?? '';

                $this->writeRequestLog(
                    $requestHandled->request,
                    $routeSummary,
                );
            },
        );

        $this->registerIntercepts();
    }

    /**
     * 사용자 로그는 별도 상세 렌더링을 제공하지 않는다.
     */
    public function renderDetail(Log $log): ?string
    {
        return null;
    }

    /**
     * 라우트별 대상 사용자 식별자(단일/복수)를 정규화해 반환한다.
     */
    protected function resolveTargetId(Request $request): string
    {
        $route = $request->route();

        // 라우트가 확정되지 않은 요청은 대상 사용자 식별자를 계산할 근거가 없으므로 빈 문자열을 반환한다.
        if (! $route instanceof Route) {
            return '';
        }

        $routeName = $route->getName();

        // 단건 조회/수정 라우트는 path parameter(id)를 감사 대상 식별자로 사용한다.
        if ($routeName === 'settings.user.edit' || $routeName === 'settings.user.update') {
            return $this->normalizeToStringOrEmpty(
                $route->parameter('id'),
            );
        }

        // 일괄 삭제 라우트는 userId가 배열/스칼라 모두 가능하므로 CSV 형태로 정규화한다.
        if ($routeName === 'settings.user.destroy') {
            $userId = $request->input('userId', []);

            if (is_array($userId)) {
                $stringUserIds = array_values(
                    array_map($this->normalizeToStringOrEmpty(...), $userId),
                );

                $validUserIds = array_filter(
                    $stringUserIds,
                    static fn (string $id): bool => $id !== '',
                );

                return implode(',', $validUserIds);
            }

            return $this->normalizeToStringOrEmpty(
                $userId,
            );
        }

        // 메일 추가/삭제 라우트는 body의 userId를 대상 식별자로 사용한다.
        if ($routeName === 'settings.user.mail.add' || $routeName === 'settings.user.mail.delete') {
            return $this->normalizeToStringOrEmpty(
                $request->input('userId'),
            );
        }

        return '';
    }

    /**
     * 현재 요청 라우트에 매핑된 로그 요약 문자열을 반환한다.
     */
    private function resolveRouteSummary(Request $request): ?string
    {
        $route = $request->route();

        // 예외/사전 처리 구간에서는 현재 요청에 라우트가 아직 바인딩되지 않았을 수 있다.
        if (! $route instanceof Route) {
            return null;
        }

        return self::SUMMARY_BY_ROUTE[$route->getName()] ?? null;
    }

    /**
     * 회원 권한(rating) 변경을 감지하는 인터셉트를 등록한다.
     *
     * @throws BindingResolutionException
     */
    private function registerIntercepts(): void
    {
        intercept(
            pointCut: self::USER_HANDLER_UPDATE_TARGET,
            name: self::USER_UPDATE_INTERCEPT_KEY,
            advice: function (callable $target, UserInterface $user, #[SensitiveParameter] array $userData): mixed {
                $beforeRating = $this->extractRating($user);
                $updatedUser = $target($user, $userData);

                $afterRating = $this->extractRating($user);
                $displayName = $this->extractDisplayName($user);

                $isRatingChanged = $beforeRating !== $afterRating;

                // 실제 등급 변경이 발생한 경우에만 감사 로그를 남긴다.
                if (! $isRatingChanged) {
                    return $updatedUser;
                }

                $ratingNames = $this->resolveRatingLabels();

                $summary = '회원 권한 수정 ('.$displayName.' : '
                    .($ratingNames[$beforeRating] ?? $beforeRating).'=>'
                    .($ratingNames[$afterRating] ?? $afterRating).')';

                $this->writeRequestLog(
                    request(),
                    $summary,
                );

                return $updatedUser;
            },
        );
    }

    /**
     * 로그 ID 후보를 문자열로 정규화하고, 불가능하면 빈 문자열을 반환한다.
     */
    private function normalizeToStringOrEmpty(mixed $value): string
    {
        if (is_scalar($value) || $value instanceof Stringable) {
            return (string) $value;
        }

        return '';
    }

    /**
     * 로그 요약 구성에 사용할 사용자 등급 코드-라벨 맵을 반환한다.
     *
     * @return array<string, string>
     */
    private function resolveRatingLabels(): array
    {
        return [
            Rating::USER => '일반회원',
            Rating::MANAGER => '매니저',
            Rating::SUPER => '관리자',
        ];
    }

    /**
     * 사용자 등급 값을 로그 비교에 사용할 수 있는 타입으로 정규화한다.
     */
    private function extractRating(UserInterface $user): string
    {
        return $user->getRating();
    }

    /**
     * 사용자 표시명을 로그 문구에 안전하게 결합할 문자열로 정규화한다.
     */
    private function extractDisplayName(UserInterface $user): string
    {
        return $user->getDisplayName();
    }
}
