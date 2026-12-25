<?php

/**
 * Class EditorGrantFactory
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Factories;

use Xpressengine\Editor\Policies\EditorPolicy;
use Xpressengine\Permission\Grant;
use Xpressengine\User\Rating;

/**
 * Class EditorGrantFactory
 *
 * 에디터 기본 Grant를 생성하는 팩토리.
 *
 * @see EditorPolicy
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorGrantFactory
{
    /**
     * 에디터 기본 권한 묶음을 생성한다.
     */
    public function makeDefault(): Grant
    {
        // 기본 에디터 권한은 일반 사용자(Rating::USER) 기준으로 모든 핵심 ability를 동일한 허용 구조로 시작한다.
        $data = [
            Grant::RATING_TYPE => Rating::USER,
            Grant::GROUP_TYPE => [],
            Grant::USER_TYPE => [],
            Grant::EXCEPT_TYPE => [],
            Grant::VGROUP_TYPE => [],
        ];

        // EditorPolicy의 gate ability 정의와 기본 권한 항목을 1:1로 맞춘다.
        $grant = new Grant();
        $grant->set(EditorPolicy::HTML, $data);
        $grant->set(EditorPolicy::TOOL, $data);
        $grant->set(EditorPolicy::UPLOAD, $data);
        $grant->set(EditorPolicy::MEDIA_LIBRARY, $data);
        $grant->set(EditorPolicy::DOWNLOAD, $data);

        return $grant;
    }
}
