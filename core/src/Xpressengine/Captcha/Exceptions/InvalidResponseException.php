<?php

/**
 * Class InvalidResponseException
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Exceptions;

use Throwable;

/**
 * Class InvalidResponseException
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class InvalidResponseException extends CaptchaException
{
    public function __construct(?string $driverName = null, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);
        $this->setMessage($this->buildMessage($driverName));
    }

    private function buildMessage(?string $driverName): string
    {
        return $driverName === null
            ? 'CAPTCHA API 응답이 유효하지 않습니다. 응답 형식을 확인하거나 CAPTCHA 서비스 상태를 점검하세요.'
            : sprintf('CAPTCHA 드라이버 [%s]의 API 응답이 유효하지 않습니다. ', $driverName)
                .'필수 필드가 누락되었거나 응답 형식이 예상과 다를 수 있습니다. API 키 설정과 네트워크 연결을 확인하세요.';
    }
}
