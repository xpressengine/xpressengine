<?php

/**
 * Class DeleteTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class DeleteTermsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DeleteTermsRequest extends FormRequest
{
    use ValidatesIdentifiers;

    public function termIds(): array
    {
        return $this->validated('id', []);
    }

    public function rules(): array
    {
        return [
            'id' => [
                'array',
            ],
            'id.*' => [
                $this->identifier(),
            ],
        ];
    }
}
