<?php

/**
 * Class CreateMediaFolderRequest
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
 * Class CreateMediaFolderRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CreateMediaFolderRequest extends FormRequest
{
    public function parentId(): string
    {
        return (string) $this->validated('parent_id', '');
    }

    public function folderName(): string
    {
        return $this->validated('name');
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'name' => [
                'required',
                'string',
            ],
        ];
    }
}
