<?php

/**
 * Class LanguageKeywordRequest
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
 * Class LanguageKeywordRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LanguageKeywordRequest extends FormRequest
{
    public function term(): ?string
    {
        return $this->validated('term');
    }

    public function rules(): array
    {
        return [
            'term' => [
                'nullable',
                'string',
            ],
        ];
    }
}
