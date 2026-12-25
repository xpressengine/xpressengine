<?php

/**
 * Class MediaLibraryIndexRequest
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
use Illuminate\Validation\Rule;
use Xpressengine\MediaLibrary\Consts\MediaLibraryIndexMode;
use Xpressengine\MediaLibrary\Models\Builders\MediaLibraryFileBuilder;

/**
 * Class MediaLibraryIndexRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryIndexRequest extends FormRequest
{
    public function folderId(): string
    {
        return (string) $this->query('folder_id', '');
    }

    public function indexMode(): int
    {
        return (int) $this->validated('index_mode', MediaLibraryIndexMode::USER);
    }

    public function keyword(): string
    {
        return (string) $this->validated('keyword', '');
    }

    public function rules(): array
    {
        return [
            'folder_id' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'index_mode' => [
                'sometimes',
                'integer',
            ],
            'keyword' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'target' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(MediaLibraryFileBuilder::SEARCHABLE_COLUMNS),
            ],
        ];
    }
}
