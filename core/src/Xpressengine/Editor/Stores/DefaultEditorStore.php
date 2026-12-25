<?php

/**
 * Class DefaultEditorStore
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Stores;

/**
 * Class DefaultEditorStore
 *
 * 요청 runtime에서 사용할 기본 Editor 식별자를 보관한다.
 *
 * - config에서 읽은 전역 기본값을 Handler가 반복 조회하지 않도록 유지한다.
 * - 인스턴스별 매핑이 없을 때 fallback으로 사용할 Editor component id만 저장한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DefaultEditorStore
{
    /**
     * 기본 Editor component 식별자다.
     */
    private string $editorId;

    /**
     * 기본 Editor 식별자를 갱신한다.
     *
     * Provider 부팅 시 config 기본값을 주입하고, 설정 변경 시 Handler가 같은 runtime 값을 갱신한다.
     */
    public function setEditorId(string $editorId): void
    {
        $this->editorId = $editorId;
    }

    /**
     * 기본 Editor 식별자를 반환한다.
     */
    public function getEditorId(): string
    {
        return $this->editorId;
    }
}
