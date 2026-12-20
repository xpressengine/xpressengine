<?php

/**
 * Class Tag
 *
 * @category    Tag
 * @package     Xpressengine\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag;

/**
 * 평면 네임스페이스를 그대로 참조하는 오래된 모델 import를 위한 호환 alias다.
 *
 * 신규 코드는 `Xpressengine\Tag\Models\Tag`를 직접 사용한다.
 *
 * @see Models\Tag
 */
class Tag extends Models\Tag
{
}
