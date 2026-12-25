<?php

/**
 * Class WidgetBoxGrantFactory
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Factories;

use Xpressengine\Permission\Grant;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;

/**
 * Class WidgetBoxGrantFactory
 *
 * WidgetBox 기본 편집 Grant를 생성하는 팩토리.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Factories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxGrantFactory
{
    /**
     * 새 WidgetBox에 적용할 기본 편집 Grant를 생성한다.
     */
    public function makeDefault(): Grant
    {
        $grant = new Grant();

        $grant->set(
            WidgetBoxPolicy::EDIT,
            [
                Grant::RATING_TYPE => Rating::SUPER,
                Grant::GROUP_TYPE => [],
                Grant::USER_TYPE => [],
                Grant::EXCEPT_TYPE => [],
            ],
        );

        return $grant;
    }
}
