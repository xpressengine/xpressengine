<?php

/**
 * Class Meta
 *
 * @category    Media
 * @package     Xpressengine\Media\Models\Meta
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Media\Models\Meta;

use Xpressengine\Database\Eloquent\DynamicModel;

/**
 * Class Meta
 *
 * Columns
 * @property int $id
 * @property string $file_id
 * @property string|null $site_key
 *
 * @category    Media
 * @package     Xpressengine\Media
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class Meta extends DynamicModel
{
    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the foreign key name for the model.
     *
     * @return string
     */
    public function getForeignKey()
    {
        return property_exists(
            $this,
            'foreignKey',
        ) ? $this->{'foreignKey'} : parent::getForeignKey();
    }
}
