<?php

/**
 * Class InvalidDriverException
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
use Xpressengine\Captcha\Facades\Captcha;

/**
 * Class InvalidDriverException
 *
 * CAPTCHA 드라이버 오류 예외.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidDriverException extends CaptchaException
{
    /**
     * InvalidDriverException 생성자
     *
     * @param string|null $driverName 전달된 드라이버 이름
     * @param int $code 예외 코드
     * @param Throwable|null $previous 이전 예외
     */
    public function __construct(?string $driverName = null, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage(
            $this->buildMessage($driverName),
        );
    }

    /**
     * 런타임에 해석 가능한 드라이버 목록을 반영해 예외 메시지를 구성한다.
     */
    private function buildMessage(?string $driverName): string
    {
        $supportedDrivers = $this->resolveSupportedDrivers();

        $supportedList = implode(', ', $supportedDrivers);
        $supportedClause = $supportedList !== ''
            ? sprintf('현재 등록된 드라이버: %s. ', $supportedList)
            : '';

        if ($driverName === null) {
            return 'CAPTCHA 드라이버를 찾을 수 없습니다. '
                .$supportedClause
                .'드라이버 이름을 확인하거나 Manager::extend() 또는 createXDriver() 패턴으로 드라이버를 등록하세요.';
        }

        return sprintf('CAPTCHA 드라이버 [%s]를 찾을 수 없습니다. ', $driverName)
            .$supportedClause
            .'드라이버 이름을 확인하거나 Manager::extend() 또는 createXDriver() 패턴으로 드라이버를 등록하세요.';
    }

    /**
     * 가능하면 퍼사드를 통해 현재 애플리케이션이 인식하는 드라이버 목록을 읽는다.
     *
     * @return array<int, string>
     */
    private function resolveSupportedDrivers(): array
    {
        try {
            $drivers = Captcha::supportedDriverNames();
        } catch (Throwable) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $drivers,
            static fn (string $driver): bool => $driver !== '',
        )));
    }
}
