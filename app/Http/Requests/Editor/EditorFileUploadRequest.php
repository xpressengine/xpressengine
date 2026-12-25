<?php

/**
 * Class EditorFileUploadRequest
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Rules\EditorFileUploadRule;
use Xpressengine\Permission\Instance as PermissionInstance;
use Xpressengine\Storage\Rules\StorageFileUploadRule;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Exceptions\InvalidArgumentException;

/**
 * Class EditorFileUploadRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorFileUploadRequest extends FormRequest
{
    public function uploadedFile(): UploadedFile
    {
        return $this->validated('file');
    }

    private AbstractEditor $editor;

    public function authorize(EditorHandler $editorHandler): bool
    {
        if ($this->file('file') === null && $this->file('image') === null) {
            throw new InvalidArgumentException();
        }

        $instanceId = $this->route('instanceId');
        $this->editor = $editorHandler->get($instanceId);

        $permission = new PermissionInstance(
            $editorHandler->getPermKey($instanceId),
        );

        return $this->editor->getConfig()->get('uploadActive')
            && ! Gate::denies('upload', $permission);
    }

    protected function failedAuthorization(): never
    {
        throw new AccessDeniedHttpException();
    }

    public function validationData(): array
    {
        return [
            'file' => $this->file('file') ?? $this->file('image'),
        ];
    }

    public function rules(): array
    {
        return [
            'file' => [
                StorageFileUploadRule::make(),
                EditorFileUploadRule::make($this->editor),
            ],
        ];
    }
}
