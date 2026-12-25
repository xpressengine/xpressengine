<?php

/**
 * Class EditorFileRequest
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

use App\Http\Requests\XeFormRequest;
use Illuminate\Contracts\Validation\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Class EditorFileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorFileRequest extends XeFormRequest
{
    public function fileId(): string
    {
        return $this->validated('fileId');
    }

    public function isMobileByAgent(): bool
    {
        return $this->originalRequest->isMobileByAgent();
    }

    public function validationData(): array
    {
        $id = $this->route('id');

        return [
            'fileId' => filled($id) ? $id : $this->input('fileId'),
        ];
    }

    public function rules(): array
    {
        return [
            'fileId' => [
                'required',
                'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new NotFoundHttpException();
    }
}
