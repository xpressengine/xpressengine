<?php

/**
 * Class DummyExtension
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
 * Class DummyExtension
 *
 * extension 을 사용하지 않을 경우 사용되는 클래스
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DummyExtension implements ExtensionInterface
{
    /**
     * 영상에서 snapshot 추출
     *
     * @param string $content media content
     * @param int $fromSecond 영상에서의 시간(초 단위)
     *
     * @return null
     */
    public function getSnapshot($content, $fromSecond = 10)
    {
        return null;
    }
}
