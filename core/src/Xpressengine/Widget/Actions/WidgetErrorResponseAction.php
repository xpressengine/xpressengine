<?php

/**
 * Class WidgetErrorResponseAction
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Actions;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Stores\WidgetErrorDisplayRatingStore;

/**
 * Class WidgetErrorResponseAction
 *
 * Widget 실행 실패를 사용자 노출 정책에 맞는 문자열 응답으로 변환한다.
 *
 * 예외 보고(report)와 사용자 노출 정책을 한 경계에서 처리한다.
 * 실패 시에도 본문 치환 파이프라인이 끊기지 않도록 항상 문자열로 수렴한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetErrorResponseAction
{
    /**
     * Widget 오류 메시지를 렌더링하는 Blade view 이름이다.
     */
    private const string ERROR_VIEW = 'widget.error';

    /**
     * 예외 리포팅 경계와 오류 view 렌더링 경계를 조합한다.
     */
    public function __construct(
        private ExceptionHandler $exceptionHandler,
        private ViewFactory $viewFactory,
        private WidgetErrorDisplayRatingStore $displayRatingStore,
    ) {
    }

    /**
     * 예외를 보고하고 사용자 등급 정책에 맞는 오류 응답 문자열을 반환한다.
     *
     * 보고(report) 단계가 실패하면 본문 치환 안정성을 위해 빈 문자열로 수렴한다.
     * 사용자 등급이 정책 목록 밖이면 오류 내용을 노출하지 않는다.
     *
     * @throws Throwable
     *
     * @noinspection DuplicatedCode
     */
    public function toResponse(Throwable $throwable, UserInterface $user): string
    {
        try {
            $this->exceptionHandler->report($throwable);
        } catch (Throwable) {
            return '';
        }

        if (! $this->passesDisplayPolicy($user->getRating())) {
            return '';
        }

        try {
            $errorView = $this->viewFactory->make(self::ERROR_VIEW, [
                'message' => $throwable->getMessage(),
            ]);

            return $errorView->render();
        } catch (Throwable $throwable) {
            if (DebugConfig::isDebugEnabled()) {
                throw $throwable;
            }

            return '';
        }
    }

    /**
     * 사용자 등급이 오류 메시지 노출 정책을 통과하는지 확인한다.
     */
    private function passesDisplayPolicy(mixed $rating): bool
    {
        if (! is_string($rating) || ($normalizedRating = trim($rating)) === '') {
            return false;
        }

        $resolvedDisplayRatings = $this->displayRatingStore->resolveDisplayRatings();

        return in_array(
            $normalizedRating,
            $this->normalizeStringList($resolvedDisplayRatings),
            strict: true,
        );
    }

    /**
     * 설정/런타임 registry 값이 섞여 들어오므로 문자열 등급만 중복 없이 남긴다.
     *
     * @param array<array-key, mixed> $values
     *
     * @return array<int, string>
     *
     * @noinspection DuplicatedCode
     */
    private function normalizeStringList(array $values): array
    {
        $normalized = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);

            if ($trimmed === '' || isset($normalized[$trimmed])) {
                continue;
            }

            $normalized[$trimmed] = true;
        }

        return array_keys($normalized);
    }
}
