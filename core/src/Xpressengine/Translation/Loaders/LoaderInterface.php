<?php

/**
 * Interface LoaderInterface
 *
 * @category    Translation
 * @package     Xpressengine\Translation\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Translation\Loaders;

use Xpressengine\Translation\LangData;

/**
 * Interface LoaderInterface
 *
 * 다국어 데이터를 load 할 수 있는 클래스
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface LoaderInterface
{
    /**
     * Load the messages by given source
     *
     * @param string $source 데이터 소스
     *
     * @return LangData
     */
    public function load($source);
}
