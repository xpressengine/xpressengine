<?php

/**
 * Class HttpXpressengineException
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\Exceptions;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Class HttpXpressengineException
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class HttpXpressengineException extends XpressengineException implements HttpExceptionInterface
{
    /**
     * HTTP 응답으로 노출할 상태 코드다.
     *
     * @var int
     */
    protected $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR;

    /**
     * 응답에 실어 보낼 헤더 목록이다.
     *
     * @var array
     */
    protected $headers = [];

    /**
     * HttpXpressengineException constructor.
     *
     * @param array $args arguments array
     * @param int|null $statusCode exception status code
     * @param Throwable|null $previous exception
     * @param array $headers header
     * @param int $code code
     */
    final public function __construct(
        $args = [],
        $statusCode = null,
        ?Throwable $previous = null,
        array $headers = [],
        $code = 0,
    ) {
        if ($statusCode !== null) {
            $this->statusCode = $statusCode;
        }

        $this->headers = $headers;

        parent::__construct($args, $code, $previous);
    }

    /**
     * HTTP 상태와 커스텀 메시지를 함께 주입한 새 인스턴스를 만든다.
     *
     * 이 팩터리는 HTTP 예외 전용 진입점이며, 베이스 HTTP 경계 안에서만 사용한다.
     */
    final public static function withMessage(
        string $message,
        array $args = [],
        $code = 0,
        ?Throwable $previous = null,
        array $headers = [],
        ?int $statusCode = null,
    ) {
        $httpException = new static(
            $args,
            $statusCode,
            $previous,
            $headers,
            $code,
        );

        $httpException->setMessage($message);
        $httpException->interpolateMessage();

        return $httpException;
    }

    /**
     * getStatusCode
     *
     * @return int status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Returns response headers.
     *
     * @return array Response headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
