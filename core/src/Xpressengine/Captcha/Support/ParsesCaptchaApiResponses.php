<?php

/**
 * Trait ParsesCaptchaApiResponses
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Support;

use JsonException;
use Psr\Http\Message\ResponseInterface;

/**
 * CAPTCHA API 응답 JSON을 읽고 드라이버별 오류 정보를 추출한다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
trait ParsesCaptchaApiResponses
{
    /**
     * 응답 바디 문자열을 JSON 배열로 변환한다.
     *
     * @param string $body 응답 바디
     * @return array<string, mixed>|null 파싱 성공 시 배열, 실패 시 null
     */
    private function decodeJsonResponseBody(string $body): ?array
    {
        try {
            $decoded = json_decode(
                json: $body,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            );
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * 응답 객체의 JSON 바디를 배열로 읽는다.
     *
     * @param ResponseInterface $response HTTP 응답
     * @return array<string, mixed>|null 파싱 성공 시 배열, 실패 시 null
     */
    private function decodeJsonResponse(ResponseInterface $response): ?array
    {
        return $this->decodeJsonResponseBody(
            $response->getBody()->getContents(),
        );
    }
}
