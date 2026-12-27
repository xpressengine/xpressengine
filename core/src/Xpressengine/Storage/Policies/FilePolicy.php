<?php

declare(strict_types=1);

namespace Xpressengine\Storage\Policies;

use App\Facades\XeSite;
use Illuminate\Auth\Access\Response;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

final readonly class FilePolicy
{
    public function __construct(
        private FilesystemConfigStore $filesystems,
        private ?AttachmentAccess $attachments = null,
    ) {
    }

    public function view(?UserInterface $user, File $file, ?string $instanceId = null): Response
    {
        $site = XeSite::getCurrentSiteKey();

        if (! $file->belongsToSite($site)) {
            return Response::denyAsNotFound();
        }

        $original = $file->origin_id === null ? $file : $file->origin;

        if ($original === null || $original->origin_id !== null || ! $original->belongsToSite($site)) {
            return Response::denyAsNotFound();
        }

        $access = $this->attachments?->allows($original, $user, $instanceId);

        if ($access !== null) {
            return $access ? Response::allow() : Response::denyAsNotFound();
        }

        if (! $this->canRead($user, $file)) {
            return Response::denyAsNotFound();
        }

        if ($original !== $file && ! $this->canRead($user, $original)) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function download(?UserInterface $user, File $file, ?string $instanceId = null): Response
    {
        return $this->view($user, $file, $instanceId);
    }

    public function delete(?UserInterface $user, File $file): Response
    {
        if (! $file->belongsToSite(XeSite::getCurrentSiteKey())) {
            return Response::denyAsNotFound();
        }

        if ($user === null) {
            return Response::deny();
        }

        return $file->isOwnedBy($user) || $user->isAdmin()
            ? Response::allow()
            : Response::deny();
    }

    private function canRead(?UserInterface $user, File $file): bool
    {
        if ($file->isPublicPath($this->filesystems)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $file->isOwnedBy($user) || $user->getRating() === Rating::SUPER;
    }
}
