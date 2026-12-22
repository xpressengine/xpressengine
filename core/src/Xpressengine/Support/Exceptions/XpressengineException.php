<?php

/**
 * XpressengineException class.
 *
 * PHP version 7
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Support\Exceptions;

use RuntimeException;
use Throwable;

/**
 * 이 Exception 클래스는 Xpressengine에서 범용적으로 사용되는 Exception이다.
 * Xpressengine에서 사용되는 Exception은 모두 이 Exception을 상속받아 사용해야 한다.
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class XpressengineException extends RuntimeException
{
    /**
     * @var array
     */
    protected $args;

    /**
     * 생성자에서는 message 대신 message에서 사용되는 변수 목록을 입력받는다.
     * message는 이 클래스를 상속받는 클래스를 정의할 때 $message 필드에 지정해야 한다
     *
     * @param array $args message 변환시 사용될 변수 목록
     * @param int $code The Exception code.
     * @param Throwable|null $previous The previous exception used for the exception chaining. Since 5.3.0
     */
    public function __construct(array $args = [], $code = 0, ?Throwable $previous = null)
    {
        $this->args = $args;

        parent::__construct(
            $this->makeMessage(),
            $code,
            $previous,
        );
    }

    /**
     * 기존 생성자 계약은 유지하면서, 커스텀 메시지를 주입한 새 인스턴스를 만든다.
     * 하위 예외도 그대로 상속받아 사용할 수 있도록 late static binding을 사용한다.
     *
     * @return static
     */
    public static function withMessage(
        string $message,
        array $args = [],
        $code = 0,
        ?Throwable $previous = null,
    ) {
        $exception = new static($args, $code, $previous);
        $exception->setMessage($message);
        $exception->message = $exception->makeMessage();

        return $exception;
    }

    /**
     * 주어진 message를 Exception의 message로 지정한다.
     *
     * @param string $message 지정할 message
     *
     * @return void
     */
    public function setMessage(string $message)
    {
        $this->message = $message;
    }

    /**
     * @return array
     */
    public function getArgs()
    {
        return $this->args;
    }

    /**
     * 하위 예외는 메시지를 직접 바꾸지 않고 완성된 문자열만 반환할 수도 있다.
     */
    protected function makeMessage()
    {
        return $this->interpolateMessage();
    }

    /**
     * 주어진 argument를 기반으로 message를 완성하여 반환한다.
     *
     * @return string 완성된 message
     */
    protected function interpolateMessage()
    {
        // 부분 치환이 먼저 일어나면 짧은 키가 긴 키를 깨뜨릴 수 있으므로 길이 기준으로 정렬한다.
        krsort($this->args);

        // 메시지 본문과 동일한 형식의 플레이스홀더로 맞추기 위해 각 키 앞에 ':'를 붙인다.
        $keys = array_map(
            function ($key) {
                return ':'.$key;
            },
            array_keys($this->args),
        );

        $this->message = str_replace(
            $keys,
            $this->args,
            $this->message,
        );

        return $this->message;
    }
}
