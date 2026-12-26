<?php

/**
 * Class AbstractUIObject
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Constructs;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Renderable;
use Stringable;
use Throwable;
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\ComponentTrait;
use Xpressengine\UIObject\Actions\UIObjectErrorResponseAction;

/**
 * Class AbstractUIObject
 *
 * UIObject 구현체가 공유하는 기본 렌더링 계약과 생성 규칙을 제공한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Constructs
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractUIObject implements ComponentInterface, Htmlable, Renderable, Stringable
{
    use ComponentTrait;

    public static int $sequence = 0;

    /**
     * UIObject 생성 시 전달받은 원본 인자다.
     */
    protected array $arguments;

    /**
     * UIObject가 기본적으로 렌더링할 html 조각이다.
     */
    protected string $template = '';

    /**
     * UIObject 생성 시 전달받은 원본 인자를 보관한다.
     */
    public function __construct(array $args = [])
    {
        $this->arguments = $args;
    }

    /**
     * UIObject를 문자열로 캐스팅할 때 렌더링 결과를 반환한다.
     *
     * @throws Throwable
     */
    public function __toString(): string
    {
        try {
            return (string) $this->render();
        } catch (Throwable $exception) {
            if (app()->bound(\Illuminate\Contracts\Debug\ExceptionHandler::class)) {
                report($exception);
            }

            if ($this->shouldExposeRenderException()) {
                throw $exception;
            }

            return '';
        }
    }

    /**
     * UIObject별 순차 식별자를 증가시켜 반환한다.
     */
    public static function seq(): int
    {
        return ++self::$sequence;
    }

    /**
     * 현재 UIObject의 html 출력을 문자열로 반환한다.
     *
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function render()
    {
        return $this->template;
    }

    /**
     * Blade/HTML 출력 경계에서는 렌더링 결과를 HTML 문자열 계약으로 노출한다.
     */
    public function toHtml(): string
    {
        return (string) $this->render();
    }

    /**
     * DebugConfig가 준비된 런타임에서만 렌더 예외 메시지를 노출한다.
     */
    private function shouldExposeRenderException(): bool
    {
        try {
            return app(UIObjectErrorResponseAction::class)->canDisplayErrors();
        } catch (Throwable) {
            return false;
        }
    }
}
