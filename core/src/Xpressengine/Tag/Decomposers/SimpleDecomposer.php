<?php

/**
 * Class SimpleDecomposer
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Decomposers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Decomposers;

use Xpressengine\Tag\Decomposers\Contracts\Decomposer;

/**
 * Class SimpleDecomposer
 *
 * 태그 검색에 사용할 분해 문자열을 한글 자모 기준으로 생성한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Decomposers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SimpleDecomposer implements Decomposer
{
    /**
     * 한글 완성형 음절 블록의 시작 코드 포인트다.
     */
    private const int HANGUL_SYLLABLES_BASE = 44_032;

    /**
     * 완성형 한글 음절 전체 개수다.
     */
    private const int HANGUL_SYLLABLES_COUNT = 11_172;

    /**
     * 같은 초성이 반복되는 음절 묶음 크기다.
     */
    private const int JUNG_JONG_COMBINATION_COUNT = 588;

    /**
     * 같은 중성 안에서 가능한 종성 조합 개수다.
     */
    private const int JONG_COMBINATION_COUNT = 28;

    /**
     * 초성 인덱스를 실제 자모 문자로 변환한다.
     *
     * @var array<int, string>
     */
    private const array CHO = [
        'ㄱ', 'ㄲ', 'ㄴ', 'ㄷ', 'ㄸ', 'ㄹ', 'ㅁ', 'ㅂ', 'ㅃ', 'ㅅ',
        'ㅆ', 'ㅇ', 'ㅈ', 'ㅉ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ',
    ];

    /**
     * 중성 인덱스를 실제 자모 문자로 변환한다.
     *
     * @var array<int, string>
     */
    private const array JUNG = [
        'ㅏ', 'ㅐ', 'ㅑ', 'ㅒ', 'ㅓ', 'ㅔ', 'ㅕ', 'ㅖ', 'ㅗ', 'ㅘ',
        'ㅙ', 'ㅚ', 'ㅛ', 'ㅜ', 'ㅝ', 'ㅞ', 'ㅟ', 'ㅠ', 'ㅡ', 'ㅢ', 'ㅣ',
    ];

    /**
     * 종성 인덱스를 실제 자모 문자로 변환한다.
     *
     * @var array<int, string>
     */
    private const array JONG = [
        '', 'ㄱ', 'ㄲ', 'ㄳ', 'ㄴ', 'ㄵ', 'ㄶ', 'ㄷ', 'ㄹ', 'ㄺ',
        'ㄻ', 'ㄼ', 'ㄽ', 'ㄾ', 'ㄿ', 'ㅀ', 'ㅁ', 'ㅂ', 'ㅄ', 'ㅅ',
        'ㅆ', 'ㅇ', 'ㅈ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ',
    ];

    /**
     * 멀티바이트 경계 계산에 사용할 문자셋을 고정한다.
     */
    public function __construct(
        private readonly string $charSet = 'UTF-8',
    ) {
    }

    /**
     * 문자열을 순회하며 한글 음절만 초성, 중성, 종성 조합으로 펼친다.
     */
    public function execute(string $string): string
    {
        $decomposed = '';
        $length = $this->strlen($string);

        for ($i = 0; $i < $length; $i++) {
            $character = $this->charAt($string, $i);
            $code = $this->ord($character);

            if ($code === null) {
                $decomposed .= $character;

                continue;
            }

            $code -= self::HANGUL_SYLLABLES_BASE;

            // 한글 완성형 음절 범위만 자모 인덱스로 분해해 검색용 문자열로 펼친다.
            if ($code >= 0 && $code < self::HANGUL_SYLLABLES_COUNT) {
                $choIndex = (int) ($code / self::JUNG_JONG_COMBINATION_COUNT);
                $jungIndex = (int) (($code % self::JUNG_JONG_COMBINATION_COUNT) / self::JONG_COMBINATION_COUNT);
                $jongIndex = $code % self::JONG_COMBINATION_COUNT;

                // 계산된 자모 인덱스를 실제 초성, 중성, 종성 문자로 이어붙인다.
                $decomposed .= self::CHO[$choIndex].self::JUNG[$jungIndex].self::JONG[$jongIndex];

                continue;
            }

            $decomposed .= $character;
        }

        return $decomposed;
    }

    /**
     * 멀티바이트 문자열 길이를 문자 단위로 계산해 바이트 오프셋 오판을 막는다.
     */
    private function strlen(string $string): int
    {
        return mb_strlen($string, $this->charSet);
    }

    /**
     * 분해 루프가 항상 문자 경계에서 움직이도록 논리 문자 하나만 잘라낸다.
     */
    private function charAt(string $string, int $offset): string
    {
        return mb_substr($string, $offset, 1, $this->charSet);
    }

    /**
     * UTF-8 문자 하나를 유니코드 코드 포인트로 복원한다.
     */
    private function ord(string $character): ?int
    {
        $length = strlen($character);

        if ($length <= 0) {
            return null;
        }

        $head = ord($character[0]);

        // ASCII 단일 바이트 문자는 그대로 코드 포인트가 된다.
        if ($head <= 0x7F) {
            return $head;
        }

        // UTF-8 선행 바이트 최소 범위보다 작으면 유효한 멀티바이트 시작이 아니다.
        if ($head < 0xC2) {
            return null;
        }

        // 2바이트 UTF-8 시퀀스를 하나의 코드 포인트로 복원한다.
        if ($head <= 0xDF && $length > 1) {
            return ($head & 0x1F) << 6 | (ord($character[1]) & 0x3F);
        }

        // 3바이트 UTF-8 시퀀스를 하나의 코드 포인트로 복원한다.
        if ($head <= 0xEF && $length > 2) {
            return ($head & 0x0F) << 12 | (ord($character[1]) & 0x3F) << 6 | (ord($character[2]) & 0x3F);
        }

        // 4바이트 UTF-8 시퀀스를 하나의 코드 포인트로 복원한다.
        if ($head <= 0xF4 && $length > 3) {
            return ($head & 0x07) << 18 | (ord($character[1]) & 0x3F) << 12 | (ord($character[2]) & 0x3F) << 6 | (ord($character[3]) & 0x3F);
        }

        return null;
    }
}
