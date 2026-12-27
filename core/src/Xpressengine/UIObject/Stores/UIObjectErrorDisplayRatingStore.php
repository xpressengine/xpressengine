<?php

/**
 * Class UIObjectErrorDisplayRatingStore
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Stores;

use Xpressengine\Register\Container;
use Xpressengine\User\Rating;

/**
 * Class UIObjectErrorDisplayRatingStore
 *
 * UIObject 오류 메시지 노출 등급 정책을 관리한다.
 *
 * 기본 정책, 설정 주입값, 런타임 registry 값을 병합해
 * UIObject 출력 오류를 어떤 사용자 등급에게 보여줄지 결정하는 단일 조회 경계를 제공한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectErrorDisplayRatingStore
{
    /**
     * Register container에 런타임 오류 노출 등급을 저장하는 registry key다.
     */
    private const string REGISTER_KEY = 'uiobject.error.display_ratings';

    /**
     * 오류 메시지를 기본적으로 볼 수 있는 관리자 등급 목록이다.
     *
     * @var array<int, string>
     */
    private const array DEFAULT_DISPLAY_ERROR_RATINGS = [
        Rating::SUPER,
        Rating::MANAGER,
    ];

    /**
     * 설정 파일에서 주입된 오류 노출 등급 목록이다.
     *
     * @var array<int, string>
     */
    private array $configuredDisplayRatings;

    /**
     * 설정 주입값을 정규화해 런타임 registry 값과 병합할 준비를 한다.
     *
     * @param array<array-key, mixed> $configuredDisplayRatings
     */
    public function __construct(
        private Container $container,
        array $configuredDisplayRatings = [],
    ) {
        $this->configuredDisplayRatings = $this->normalizeRatings(
            $configuredDisplayRatings,
        );
    }

    /**
     * 노출 가능 등급 하나를 추가한다.
     *
     * 런타임 확장 지점에서 빈 등급이 registry에 쌓이지 않도록 저장 전에 정규화한다.
     *
     * @noinspection PhpUnused
     */
    public function addDisplayRating(string $rating): void
    {
        $normalizedRating = trim($rating);

        if ($normalizedRating === '') {
            return;
        }

        $this->container->push(self::REGISTER_KEY, $normalizedRating);
    }

    /**
     * 런타임 오류 노출 등급 목록을 통째로 교체한다.
     *
     * @param array<array-key, mixed> $ratings
     *
     * @noinspection PhpUnused
     */
    public function replaceDisplayRatings(array $ratings): void
    {
        $this->container->set(
            self::REGISTER_KEY,
            $this->normalizeRatings($ratings),
        );
    }

    /**
     * @return array<int, string>
     *
     * 기본/설정/runtime 등급을 순서대로 병합해 최종 노출 정책을 반환한다.
     *
     * registry 값이 배열이 아니면 런타임 확장값이 없는 것으로 취급해 기본 정책을 유지한다.
     */
    public function resolveDisplayRatings(): array
    {
        $configured = $this->container->get(self::REGISTER_KEY, []);

        $runtimeRatings = $this->normalizeRatings(
            is_array($configured) ? $configured : [],
        );

        return $this->normalizeRatings(array_merge(
            self::DEFAULT_DISPLAY_ERROR_RATINGS,
            $this->configuredDisplayRatings,
            $runtimeRatings,
        ));
    }

    /**
     * 등급 정책은 순서 유지와 중복 제거가 필요하므로 문자열 등급만 map key로 축약한다.
     *
     * @param array<array-key, mixed> $ratings
     *
     * @return array<int, string>
     *
     * @noinspection DuplicatedCode
     */
    private function normalizeRatings(array $ratings): array
    {
        $normalized = [];

        foreach ($ratings as $rating) {
            // 정책 병합 과정에서 섞인 비문자열/공백/중복 등급은 최종 노출 정책에서 제외한다.
            if (! is_string($rating)) {
                continue;
            }

            $normalizedRating = trim($rating);

            if ($normalizedRating === '' || isset($normalized[$normalizedRating])) {
                continue;
            }

            $normalized[$normalizedRating] = true;
        }

        return array_keys($normalized);
    }
}
