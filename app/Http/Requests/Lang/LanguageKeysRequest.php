<?php

/**
 * Class LanguageKeysRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Lang;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class LanguageKeysRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LanguageKeysRequest extends FormRequest
{
    /**
     * @return array<array-key, string>
     */
    public function translationKeys(): array
    {
        return $this->validated('keys');
    }

    public function rules(): array
    {
        return [
            'keys' => [
                'array',
            ],
            'keys.*' => [
                'required',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        $keys = $this->input('keys');

        return [
            'keys' => is_array($keys) ? $keys : [$keys],
        ];
    }
}
