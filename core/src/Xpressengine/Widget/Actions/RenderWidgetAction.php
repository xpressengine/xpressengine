<?php

/**
 * Class RenderWidgetAction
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

use Illuminate\Contracts\Container\BindingResolutionException;
use Xpressengine\Translation\Translator;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Exceptions\InvalidWidgetClassException;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
use Xpressengine\Widget\WidgetFactory;

/**
 * Class RenderWidgetAction
 *
 * Widget 렌더링 대상 생성과 런타임 노출 조건 검사를 담당한다.
 *
 * Widget 인스턴스 생성은 WidgetFactory에 위임한다.
 * locale/rating 같은 마지막 노출 정책만 여기서 판정하고 실제 예외 노출 정책은 handler에 남긴다.
 * 렌더링 실패를 오류로 볼지 숨김 처리로 볼지는 상위 handler가 결정하도록 반환값 계약을 단순하게 유지한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class RenderWidgetAction
{
    /**
     * Widget registry와 container 생성 경계는 WidgetFactory로 제한한다.
     */
    public function __construct(
        private WidgetFactory $widgetFactory,
    ) {
    }

    /**
     * Widget을 생성하고 locale/rating 노출 조건을 만족하면 렌더링 결과를 반환한다.
     * `WidgetRenderUIObject` 같은 상위 caller는 top-level 입력을 이 payload로 재조립한 뒤 이 action에 전달한다.
     * 이 action은 빈 문자열 반환을 "노출 금지" 신호로 사용하고, 예외는 상위 handler가 오류 정책에 따라 처리한다.
     *
     * $args payload 구조:
     *  {
     *      '@attributes' => [
     *          'id' => 'widget/board@list',
     *          'title' => '미디어 위젯',
     *          'skin-id' => 'widget/board@list/skin/together@media',
     *          'activate' => 'activate',
     *          'locale' => ['ko'],
     *          ...,
     *      ],
     *      '나머지 key들은 widget별 설정 data이다.',
     *  }
     *
     * @param array<string, mixed> $args
     *
     * @throws BindingResolutionException
     * @throws InvalidWidgetClassException 등록 class가 Widget 계약을 따르지 않는 경우
     * @throws NotFoundWidgetException 등록된 Widget id를 찾을 수 없는 경우
     */
    public function render(string $widgetId, array $args, UserInterface $user): mixed
    {
        $widget = $this->widgetFactory->make(
            $widgetId,
            $args,
        );

        $passesLocaleConstraint = $this->passesLocaleConstraint($args);

        $passesRatingConstraint = $this->passesRatingConstraint(
            $widget::$ratingWhiteList,
            $user->getRating(),
        );

        // locale/rating 정책 불일치는 예외가 아니라 "렌더링하지 않음"으로 처리해 본문 치환 흐름을 유지한다.
        if (! $passesLocaleConstraint || ! $passesRatingConstraint) {
            return '';
        }

        return $widget->render();
    }

    /**
     * Widget payload의 locale 제한이 현재 런타임 locale과 맞는지 확인한다.
     *
     * locale 조건이 비어 있으면 전역 노출 widget으로 간주한다.
     *
     * @param array<string, mixed> $args
     */
    private function passesLocaleConstraint(array $args): bool
    {
        $locales = $this->normalizeStringList(
            WidgetAttribute::getLocales($args),
        );

        if (blank($locales)) {
            return true;
        }

        $locale = app()->bound(Translator::class) ? trim((string) app(Translator::class)->getLocale()) : '';

        if ($locale === '') {
            $locale = 'en';
        }

        return in_array(
            $locale,
            $locales,
            strict: true,
        );
    }

    /**
     * 사용자 등급이 widget class가 허용한 white list에 포함되는지 확인한다.
     *
     * @param array<array-key, mixed> $ratingWhiteList
     */
    private function passesRatingConstraint(array $ratingWhiteList, mixed $rating): bool
    {
        if (! is_string($rating) || ($normalizedRating = trim($rating)) === '') {
            return false;
        }

        return in_array(
            $normalizedRating,
            $this->normalizeStringList($ratingWhiteList),
            strict: true,
        );
    }

    /**
     * 외부 설정값에는 공백/중복/비문자열 값이 섞일 수 있으므로 비교 전 안전한 문자열 목록으로 축소한다.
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
