<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\InvalidArgumentHttpException;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserInterface;

final class UpdateUserRequest extends FormRequest
{
    use HasUserFields;

    private UserInterface $targetUser;

    public function status(): mixed
    {
        return $this->validated('status');
    }

    public function rating(): mixed
    {
        return $this->validated('rating');
    }

    public function groupIds(): mixed
    {
        return $this->input('group_id') ?: [];
    }

    protected function prepareForValidation(): void
    {
        $user = app(UserHandler::class)->users()->with(
            'groups',
            'emails',
            'accounts'
        )->find($this->route('id'));

        if ($user === null) {
            $e = new InvalidArgumentHttpException();
            $e->setMessage(xe_trans('xe::userNotFound'));

            throw $e;
        }

        $this->targetUser = $user;
    }

    public function targetUser(): UserInterface
    {
        return $this->targetUser;
    }

    public function rules(UserHandler $handler): array
    {
        return [
            'email' => [
                'email',
            ],
            'rating' => [
                'required',
            ],
            'status' => [
                'required',
            ],
        ] + $this->userFieldRules($handler);
    }
}
