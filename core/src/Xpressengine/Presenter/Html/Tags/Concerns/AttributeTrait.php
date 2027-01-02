<?php

/**
 * Trait AttributeTrait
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

/**
 * Trait AttributeTrait
 *
 * HTML tag 렌더링에 필요한 attribute 상태를 관리한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait AttributeTrait
{
    /**
     * 렌더링 시 HTML attribute로 변환될 key/value 목록.
     *
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    /**
     * HTML attribute를 설정하고 fluent chain을 유지한다.
     *
     * value는 boolean/string/array 등 tag별 렌더링 정책에 따라 후속 단계에서 해석된다.
     */
    public function attr(string $name, mixed $value): static
    {
        $this->attributes[$name] = $value;

        return $this;
    }

    /**
     * @return array{url: string, integrity?: string, crossorigin?: string}
     */
    private function asyncAsset(string $url): array
    {
        $attributes = array_change_key_case($this->attributes);
        $asset = ['url' => $url];

        foreach (['integrity', 'crossorigin'] as $name) {
            if (isset($attributes[$name]) && $attributes[$name] !== false) {
                $asset[$name] = $attributes[$name] === true ? '' : (string) $attributes[$name];
            }
        }

        return $asset;
    }
}
