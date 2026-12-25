<?php

/**
 * Interface Presentable
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter;

use Illuminate\Contracts\Support\Renderable;

/**
 * Interface Presentable
 *
 * Presenter가 따라야 할 렌더링 계약을 정의한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see \Illuminate\Http\Request::initializeFormats()
 */
interface Presentable extends Renderable
{
    /**
     * Presenter format resolver가 이 렌더러를 식별하는 키를 반환한다.
     *
     * @see \Illuminate\Http\Request::initializeFormats()
     */
    public static function format(): string;
}
