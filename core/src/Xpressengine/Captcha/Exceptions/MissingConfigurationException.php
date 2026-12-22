<?php

/**
 * Class MissingConfigurationException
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
 * Class MissingConfigurationException
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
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
            ? 'CAPTCHA 설정을 불러올 수 없습니다. 필수 값(siteKey, secretKey, clientId 등)이 누락되었을 수 있습니다.'
            : sprintf(
                'CAPTCHA 드라이버 [%s]에 필요한 설정이 누락되었습니다. 필수 값(siteKey, secretKey, clientId 등)이 모두 설정되어 있어야 합니다.',
                $driverName,
            );
    }
}
