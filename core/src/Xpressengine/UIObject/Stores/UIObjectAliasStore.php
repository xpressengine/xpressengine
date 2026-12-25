<?php

/**
 * Class UIObjectAliasStore
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Stores;

/**
 * Class UIObjectAliasStore
 *
 * UIObject alias와 실제 component id 매핑을 보관한다.
 *
 * - alias 등록과 해석 규칙을 메모리 store 한 곳에 모은다.
 * - UIObject 조회 계층이 별도 설정 해석 없이 동일한 alias 결과를 재사용하게 한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectAliasStore
{
    /**
     * 초기 alias 매핑을 주입해 요청 수명주기 동안 동일한 해석 기준을 유지한다.
     *
     * @param array<string, string> $aliases
     */
    public function __construct(
        private array $aliases = [],
    ) {
    }

    /**
     * alias를 등록하거나 덮어쓴다.
     */
    public function setAlias(string $alias, string $id): void
    {
        $this->aliases[$alias] = $id;
    }

    /**
     * 호출부가 alias 여부를 몰라도 되도록 실제 UIObject id를 반환한다.
     */
    public function resolveId(string $id): string
    {
        return $this->aliases[$id] ?? $id;
    }
}
