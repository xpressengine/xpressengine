<?php

/**
 * Trait TargetTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags\Concerns;

/**
 * CSS/JS tag에 conditional comment target 조건을 보관한다.
 */
trait TargetTrait
{
    /**
     * conditional comment에 사용할 target 조건.
     *
     * null이면 조건부 주석 없이 일반 tag로 렌더링된다.
     */
    protected ?string $target = null;

    /**
     * 현재 tag를 감쌀 conditional comment 조건을 지정한다.
     *
     * 이 메서드는 조건 문자열의 문법을 검증하지 않고, 레거시 호출부가 전달한 조건을 그대로 보존한다.
     */
    public function target(string $target): static
    {
        $this->target = $target;

        return $this;
    }
}
