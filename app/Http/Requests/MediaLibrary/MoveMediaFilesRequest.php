<?php

/**
 * Class MoveMediaFilesRequest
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

use Illuminate\Support\Arr;

/**
 * Class MoveMediaFilesRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MoveMediaFilesRequest extends MediaAdminRequest
{
    public function folderId(): string
    {
        return (string) $this->validated('folder_id');
    }

    /**
     * @return list<string>
     */
    public function fileIds(): array
    {
        return $this->validated('file_ids');
    }

    public function validationData(): array
    {
        return [
            'folder_id' => $this->input('folder_id'),
            'file_ids' => Arr::flatten(Arr::wrap($this->input(
                'file_id',
                $this->input('file_ids'),
            ))),
        ];
    }

    public function rules(): array
    {
        return [
            'folder_id' => [
                'nullable',
                'string',
            ],
            'file_ids' => [
                'required',
                'array',
            ],
            'file_ids.*' => [
                'required',
                'string',
            ],
        ];
    }
}
