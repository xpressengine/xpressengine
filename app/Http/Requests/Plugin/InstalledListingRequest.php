<?php

/**
 * Class InstalledListingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Plugin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class InstalledListingRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstalledListingRequest extends FormRequest
{
    public function component(): ?string
    {
        return $this->validated('component');
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                'in:activated,deactivated',
            ],
            'query' => [
                'nullable',
                'string',
            ],
            'component' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function filters(): array
    {
        return [
            'status' => $this->validated('status'),
            'keyword' => $this->validated('query'),
        ];
    }
}
