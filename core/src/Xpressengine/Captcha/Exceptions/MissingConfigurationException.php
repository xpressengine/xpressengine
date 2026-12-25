<?php

/**
 * Class MissingConfigurationException
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Exceptions;

use Throwable;

/**
 * Class MissingConfigurationException
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MissingConfigurationException extends CaptchaException
{
    public function __construct(?string $driverName = null, int $code = 0, ?Throwable $previous = null)
    {
        // The legacy class inherits the public root constructor unchanged.
        parent::__construct([], $code, $previous);
        $this->setMessage($this->buildMessage($driverName));
    }

    private function buildMessage(?string $driverName): string
    {
        return $driverName === null
            ? 'CAPTCHA 설정을 불러올 수 없습니다. 필수 설정값을 확인하세요.'
            : sprintf(
                'CAPTCHA 드라이버 [%s]에 필요한 설정이 누락되었습니다. 필수 설정값을 확인하세요.',
                $driverName,
            );
    }
}
