<?php

/**
 * Class RecoverOperationRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Foundation\Operations\OperationId;

/**
 * Class RecoverOperationRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RecoverOperationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'string',
                'regex:'.OperationId::PATTERN,
            ],
        ];
    }

    public function operationId(): string
    {
        return $this->validated('id');
    }
}
