<?php

/**
 * Trait LocatableTrait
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

use Xpressengine\Presenter\Html\Constants\OutputLocation;

/**
 * Trait LocatableTrait
 *
 * HTML presenter tag가 렌더링될 출력 위치 목록을 관리한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait LocatableTrait
{
    /**
     * 현재 tag 인스턴스가 렌더링될 presenter location 목록.
     *
     * @var array<int, string>
     */
    protected array $locations = [];

    /**
     * 지정한 영역의 append 위치에 tag를 등록한다.
     *
     * `$location`은 `head`, `body` 같은 영역 이름이며, 실제 저장 값은 `<area>.append` 형식이다.
     */
    public function appendTo(string $location): static
    {
        return $this->location(
            OutputLocation::compose($location, position: OutputLocation::POSITION_APPEND),
        );
    }

    /**
     * 지정한 영역의 prepend 위치에 tag를 등록한다.
     *
     * `$location`은 `head`, `body` 같은 영역 이름이며, 실제 저장 값은 `<area>.prepend` 형식이다.
     */
    public function prependTo(string $location): static
    {
        return $this->location(
            OutputLocation::compose($location, position: OutputLocation::POSITION_PREPEND),
        );
    }

    /**
     * 완성된 presenter location 문자열을 중복 없이 누적한다.
     *
     * 호출자가 이미 `body.append`처럼 세부 위치를 알고 있을 때 사용하는 가장 낮은 수준의 등록 메서드다.
     */
    public function location(string $location): static
    {
        $this->locations[] = $location;

        // 동일 location 중복과 빈 값을 제거해 출력 registry key가 안정적으로 유지되도록 한다.
        $this->locations = array_values(
            array_filter(array_unique($this->locations)),
        );

        return $this;
    }

    /**
     * tag가 렌더링될 location 목록을 반환한다.
     *
     * 명시 등록된 location이 없으면 tag 구현체의 기본 위치를 사용해 출력 누락을 방지한다.
     *
     * @return array<int, string>
     */
    public function getLocations(): array
    {
        return $this->locations !== [] ? $this->locations : $this->defaultLocations();
    }

    /**
     * location 미지정 tag가 사용할 기본 출력 위치를 반환한다.
     *
     * CSS/JS/HTML tag 구현체는 이 hook을 통해 각 tag의 자연스러운 출력 영역을 명시한다.
     *
     * @return array<int, string>
     */
    abstract protected function defaultLocations(): array;
}
