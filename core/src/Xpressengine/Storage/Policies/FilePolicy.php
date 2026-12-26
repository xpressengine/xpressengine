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
    public function __construct(private FilesystemConfigStore $filesystems)
    {
    }

    public function view(?UserInterface $user, File $file): Response
    {
        $site = XeSite::getCurrentSiteKey();

        if (! $this->canRead($user, $file, $site)) {
            return Response::denyAsNotFound();
        }

        if ($file->origin_id === null) {
            return Response::allow();
        }

        $origin = $file->origin;
        if ($origin === null || $origin->origin_id !== null) {
            return Response::denyAsNotFound();
        }

        return $this->canRead($user, $origin, $site)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function download(?UserInterface $user, File $file): Response
    {
        return $this->view($user, $file);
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

    private function canRead(?UserInterface $user, File $file, string $site): bool
    {
        if (! $file->belongsToSite($site)) {
            return false;
        }

        if ($file->isPublicPath($this->filesystems)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $file->isOwnedBy($user) || $user->getRating() === Rating::SUPER;
    }
}
