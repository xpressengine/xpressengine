<?php

/**
 * Class EditorMentionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class EditorMentionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorMentionRequest extends FormRequest
{
    public function keyword(): string
    {
        return (string) $this->validated('string');
    }

    public function rules(): array
    {
        return [
            'string' => [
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
