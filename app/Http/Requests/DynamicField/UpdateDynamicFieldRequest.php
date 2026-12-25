<?php

/**
 * Class UpdateDynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\DynamicField;

use App\Http\Sections\DynamicFieldSection;

/**
 * Class UpdateDynamicFieldRequest
 *
 * @category    Http
 * @package     App\Http\Requests\DynamicField
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateDynamicFieldRequest extends DynamicFieldRequest
{
    public function rules(): array
    {
        return DynamicFieldSection::getUpdateRules();
    }
}
