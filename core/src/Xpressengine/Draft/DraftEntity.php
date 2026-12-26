<?php

/**
 * Class DraftEntity
 *
 * @category    Draft
 * @package     Xpressengine\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Draft;

use Xpressengine\Support\Entity;

/**
 * Class DraftEntity
 *
 * 임시저장 데이터 객체
 *
 * @category    Draft
 * @package     Xpressengine\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @property string $id
 * @property string $user_id
 * @property string $key
 * @property string $val
 * @property string $etc
 * @property int $is_auto
 * @property string $created_at
 */
class DraftEntity extends Entity
{
    protected $guarded = ['id'];

    /**
     * Convert the entity instance to an array.
     *
     * @return array
     */
    public function toArray()
    {
        $array = parent::toArray();
        $array['etc'] = unserialize($array['etc']);

        return $array;
    }
}
