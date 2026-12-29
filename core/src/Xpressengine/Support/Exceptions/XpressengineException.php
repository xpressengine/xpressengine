<?php

/**
 * Class XpressengineException
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Support\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Class XpressengineException
 *
 * 이 Exception 클래스는 Xpressengine에서 범용적으로 사용되는 Exception이다.
 * Xpressengine에서 사용되는 Exception은 모두 이 Exception을 상속받아 사용해야 한다.
 *
 * @category    Exceptions
 * @package     Xpressengine\Support\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class XpressengineException extends RuntimeException
{
    /**
     * @var array
     */
    protected array $args;

    /**
     * 생성자에서는 message 대신 message에서 사용되는 변수 목록을 입력받는다.
     * message는 이 클래스를 상속받는 클래스를 정의할 때 $message 필드에 지정해야 한다
     *
     * @param array $args message 변환시 사용될 변수 목록
     * @param int $code The Exception code.
     * @param Throwable|null $previous The previous exception used for the exception chaining. Since 5.3.0
     */
    public function __construct(array $args = [], int $code = 0, ?Throwable $previous = null)
    {
        $this->args = $args;

        parent::__construct(
            $this->interpolateMessage(),
            $code,
            $previous,
        );
    }

    /**
     * 기존 생성자 계약은 유지하면서, 커스텀 메시지를 주입한 새 인스턴스를 만든다.
     * 생성자가 ($args, $code, $previous)를 받지 않는 하위 예외는 이 팩토리를 재정의해야 한다.
     *
     * @return static
     */
    public static function withMessage(
        string $message,
        array $args = [],
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        $exceptionClass = static::class;
        $exception = new $exceptionClass($args, $code, $previous);
        $exception->setMessage($message);
        $exception->interpolateMessage();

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

    public function getArgs(): array
    {
        return $this->args;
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
