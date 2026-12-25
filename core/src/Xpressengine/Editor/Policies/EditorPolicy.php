<?php

/**
 * Class EditorPolicy
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Policies;

use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Stores\EditorPermissionStore;
use Xpressengine\Permission\Permission;
use Xpressengine\User\UserInterface;

/**
 * Class EditorPolicy
 *
 * Delegates editor authorization to the existing permission-instance gate.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorPolicy
{
    public const string HTML = 'html';

    public const string TOOL = 'tool';

    public const string UPLOAD = 'upload';

    public const string MEDIA_LIBRARY = 'medialibrary';

    public const string DOWNLOAD = 'download';

    public function __construct(
        private EditorPermissionStore $editorPermissionStore,
        private GateContract $gateContract,
    ) {
    }

    public function __call(string $name, array $arguments): bool
    {
        [$user, $editor] = $arguments;

        return $this->allows(
            ability: $name,
            user: $user,
            editor: $editor,
        );
    }

    public function upload(UserInterface $user, AbstractEditor $editor): bool
    {
        if (! $editor->getConfig()->get('uploadActive')) {
            return false;
        }

        return $this->allows(
            ability: self::UPLOAD,
            user: $user,
            editor: $editor,
        );
    }

    public function download(UserInterface $user, AbstractEditor $editor): bool
    {
        return $this->allows(
            ability: self::DOWNLOAD,
            user: $user,
            editor: $editor,
        );
    }

    private function allows(string $ability, UserInterface $user, AbstractEditor $editor): bool
    {
        $editorPermission = $this->editorPermissionStore->findPermission(
            $editor->getInstanceId(),
        );

        if (! $editorPermission instanceof Permission) {
            return true;
        }

        return $this->gateContract->forUser($user)->allows(
            $ability,
            $editorPermission,
        );
    }
}
