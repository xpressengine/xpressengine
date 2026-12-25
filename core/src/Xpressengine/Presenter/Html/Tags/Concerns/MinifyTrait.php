<?php

/**
 * Trait MinifyTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags\Concerns;

use Xpressengine\Presenter\Exceptions\MinifyNotAllowedException;

/**
 * Trait MinifyTrait
 *
 * 단일 CSS/JS asset tag에 minified 대체 파일 경로를 연결한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait MinifyTrait
{
    /**
     * 현재 asset의 minified 대체 파일 경로.
     *
     * null이면 minified 출력 요청이 있어도 원본 파일 경로가 사용된다.
     */
    protected ?string $minified = null;

    /**
     * minified 파일을 기본 출력 후보로 사용할지 나타내는 플래그.
     *
     * 현재 trait은 플래그 저장만 담당하며, 해석 방식은 이 trait을 사용하는 tag 구현체가 결정한다.
     */
    protected bool $useMinified = false;

    /**
     * 단일 asset에 대응하는 minified 파일 경로를 등록한다.
     *
     * 여러 파일을 한 tag 인스턴스에 묶은 상태에서는 어떤 원본에 대한 대체 파일인지
     * 모호해지므로 명시적으로 예외를 던져 잘못된 asset 매핑을 막는다.
     *
     * @throws MinifyNotAllowedException 여러 파일을 가진 tag 인스턴스에 minified 경로를 지정한 경우.
     */
    public function min(string $minified, bool $useMinified = false): static
    {
        if (count($this->files) > 1) {
            throw new MinifyNotAllowedException();
        }

        $this->minified = $minified;
        $this->useMinified = $useMinified;

        return $this;
    }
}
