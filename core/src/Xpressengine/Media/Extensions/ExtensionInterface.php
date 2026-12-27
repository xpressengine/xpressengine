<?php

/**
 * Interface ExtensionInterface
 *
 * @category    Media
 * @package     Xpressengine\Media\Extensions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Extensions;

/**
 * Interface ExtensionInterface
 *
 * extension 의 기능을 정의 함
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface ExtensionInterface
{
    /**
     * 영상에서 snapshot 추출
     *
     * @param string $content media content
     * @param int $fromSecond 영상에서의 시간(초 단위)
     *
     * @return null|string
     */
    public function getSnapshot($content, $fromSecond = 10);
}
