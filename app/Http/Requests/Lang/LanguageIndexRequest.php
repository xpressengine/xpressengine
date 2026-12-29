<?php

/**
 * Class LanguageIndexRequest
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
 * Class LanguageIndexRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Lang
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LanguageIndexRequest extends FormRequest
{
    public function translationNamespace(): ?string
    {
        return $this->validated('namespace');
    }

    public function keyword(): ?string
    {
        return $this->validated('keyword');
    }

    public function rules(): array
    {
        return [
            'namespace' => [
                'nullable',
                'string',
            ],
            'keyword' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function validationData(): array
    {
        return $this->query();
    }
}
