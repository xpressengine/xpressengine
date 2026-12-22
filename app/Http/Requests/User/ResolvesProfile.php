<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Permission\Instance;
use Xpressengine\User\Exceptions\UserNotFoundException;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;

trait ResolvesProfile
{
    private function retrieveUser($id, UserHandler $handler): User
    {
        $user = $handler->users()->find($id);

        if ($user === null) {
            $user = $handler->users()->where(['display_name' => $id])->first();
        }

        if ($user === null) {
            $e = new UserNotFoundException;

            throw new HttpException(404, xe_trans('xe::userNotFound'), $e);
        }

        return $user;
    }

    /**
     * Get grant
     *
     * @param User $user user
     * @return array
     */
    private function getGrant(User $user): array
    {
        if (! Auth::check()) {
            return [
                'modify' => false,
                'manage' => false,
            ];
        }

        /** @var Guard $guard */
        $guard = Auth::guard();
        $logged = $guard->user();
        $isAdmin = $logged->isAdmin();

        return [
            'modify' => $isAdmin || $logged->getId() === $user->getId(),
            'manage' => $isAdmin || ($logged->isManager() && $logged->can('access', new Instance('settings.user.edit'))),
        ];
    }
}
