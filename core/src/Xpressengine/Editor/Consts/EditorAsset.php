<?php

/**
 * Class EditorAsset
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Consts;

/**
 * Class EditorAsset
 *
 * Editor 프론트엔드 런타임에서 사용하는 asset 경로를 관리한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Consts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorAsset
{
    /**
     * Editor 렌더링과 콘텐츠 스타일 주입에서 공유하는 런타임 번들 경로다.
     */
    public const string RUNTIME_SCRIPT_PATH = 'assets/core/editor/editor.bundle.js';

    /**
     * Asset 경로 전용 클래스이므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }
}
