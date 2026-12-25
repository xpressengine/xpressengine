<?php

/**
 * Class DropMediaItemsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class DropMediaItemsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DropMediaItemsRequest extends FormRequest
{
    public function targetIds(): array
    {
        return (array) $this->validated('target_ids');
    }

    public function rules(): array
    {
        return [
            'target_ids' => [
                'required',
            ],
        ];
    }
}
