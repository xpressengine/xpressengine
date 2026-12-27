<?php

/**
 * Class TagWordNormalizer
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Class TagWordNormalizer
 *
 * 자유 형식 태그 입력을 중복 없는 안정적인 단어 목록으로 정규화한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagWordNormalizer
{
    /**
     * 문자열과 배열 입력을 모두 받아 정리된 태그 단어 배열로 바꾼다.
     *
     * @return array<int, string>
     */
    public function normalize(array|string $words): array
    {
        return $this->refineWords(
            $this->explodeWords($words),
        );
    }

    /**
     * 정제 전에 쉼표와 해시 구분자를 기준으로 단어 조각을 펼친다.
     */
    private function explodeWords(array|string $words): SupportCollection
    {
        return (new SupportCollection(Arr::wrap($words)))
            ->map(
                static function (mixed $rawWord): array {
                    if (is_string($rawWord)) {
                        // 혼합 구분자는 레거시 입력 관례에 맞춰 쉼표를 우선한다.
                        // 한 입력값 안에서 여러 구분자를 동시에 해석하면 태그 본문에 포함된 기호까지 분해될 수 있다.
                        if (str_contains($rawWord, ',')) {
                            return explode(',', $rawWord);
                        }

                        if (str_contains($rawWord, '#')) {
                            return explode('#', $rawWord);
                        }
                    }

                    // 배열이나 숫자처럼 이미 단일 값으로 전달된 입력은 이후 정제 단계에서 일관되게 거르도록 감싼다.
                    return Arr::wrap($rawWord);
                },
            )
            ->collapse();
    }

    /**
     * 공백 제거, trim, 중복 제거를 거쳐 결정적인 단어 목록으로 축약한다.
     *
     * @return array<int, string>
     */
    private function refineWords(SupportCollection $words): array
    {
        return $words
            ->filter()
            ->map(fn (mixed $word): mixed => $this->cleanWord($word))
            ->map(static fn (mixed $word): mixed => is_string($word) ? trim($word) : $word)
            ->reject(static fn (mixed $word): bool => ! is_string($word) || blank($word))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 실제 태그 내용은 유지하고 구분자 노이즈만 걷어낸다.
     */
    private function cleanWord(mixed $word): mixed
    {
        if (! is_string($word)) {
            return $word;
        }

        // 분해 단계 이후에도 남을 수 있는 쉼표/공백 조합과 연속 해시를 한 번 더 걷어 입력 형태를 안정화한다.
        return preg_replace(['/,\s+/', '/#+/'], [',', ''], $word);
    }
}
