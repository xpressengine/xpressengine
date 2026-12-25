<?php

/**
 * Class PluginItemsRequest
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
 * Class PluginItemsRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginItemsRequest extends FormRequest
{
    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function keyword(): ?string
    {
        return $this->validated('q');
    }

    public function author(): ?string
    {
        return $this->validated('author');
    }

    public function tag(): ?string
    {
        return $this->validated('tag');
    }

    public function collectionFilter(): ?string
    {
        return $this->validated('filter');
    }

    public function rules(): array
    {
        return [
            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'q' => [
                'nullable',
                'string',
            ],
            'author' => [
                'nullable',
                'string',
            ],
            'tag' => [
                'nullable',
                'string',
            ],
            'filter' => [
                'nullable',
                'string',
            ],
        ];
    }
}
