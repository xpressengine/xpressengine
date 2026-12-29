<?php

declare(strict_types=1);

namespace Xpressengine\Storage\Policies;

use Xpressengine\Storage\Models\File;
use Xpressengine\User\UserInterface;

interface AttachmentAccess
{
    public function requiresPrivateStorage(string $instanceId): bool;

    /**
     * 관리 대상 첨부 관계가 없을 때만 null을 반환한다.
     */
    public function allows(File $original, ?UserInterface $user, ?string $instanceId): ?bool;
}
