<?php

/**
 * Class GroupInspect
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Permission\Inspects;

use Illuminate\Support\Arr;
use Xpressengine\Permission\Inspects\Concerns\PermissionInspectInterface;
use Xpressengine\User\UserInterface;

/**
 * Class GroupInspect
 *
 * @category    Permission
 * @package     Xpressengine\Permission\Inspects
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GroupInspect implements PermissionInspectInterface
{
    public function isInspect(UserInterface $user, string|array|null $criterion): bool
    {
        $criterion = Arr::wrap($criterion);

        if (blank($criterion)) {
            return false;
        }

        $userGroupKeys = $this->extractGroupKeys($user->getGroups() ?? []);

        return collect($userGroupKeys)->intersect($criterion)->isNotEmpty();
    }

    private function extractGroupKeys(iterable $groups): array
    {
        return collect($groups)->map($this->resolveGroupKey(...))
            ->filter(static fn ($id): bool => (is_string($id) || is_int($id)) && $id !== '')->all();
    }

    private function resolveGroupKey(mixed $group): mixed
    {
        if (is_object($group) && isset($group->id)) {
            return $group->id;
        }

        if (is_array($group) && isset($group['id'])) {
            return $group['id'];
        }

        return $group;
    }
}
