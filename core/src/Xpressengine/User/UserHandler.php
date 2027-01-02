<?php

/**
 * Class UserHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Validation\Factory as Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Validation\Rule;
use SensitiveParameter;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Register\Container;
use Xpressengine\Support\Exceptions\InvalidArgumentException;
use Xpressengine\User\Exceptions\AccountAlreadyExistsException;
use Xpressengine\User\Exceptions\CannotDeleteUserHavingSuperRatingException;
use Xpressengine\User\Exceptions\InvalidAccountInfoException;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserTermAgree;
use Xpressengine\User\Repositories\PendingEmailRepository;
use Xpressengine\User\Repositories\PendingEmailRepositoryInterface;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\Repositories\UserAccountRepository;
use Xpressengine\User\Repositories\UserAccountRepositoryInterface;
use Xpressengine\User\Repositories\UserEmailRepository;
use Xpressengine\User\Repositories\UserEmailRepositoryInterface;
use Xpressengine\User\Repositories\UserGroupRepository;
use Xpressengine\User\Repositories\UserGroupRepositoryInterface;
use Xpressengine\User\Repositories\UserRepository;
use Xpressengine\User\Repositories\UserRepositoryInterface;

/**
 * Class UserHandler
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @mixin UserRepository
 * @method \Xpressengine\Database\VirtualConnectionInterface getConnection()
 */
class UserHandler
{
    protected $users;

    protected $accounts;

    protected $groups;

    protected $emails;

    private $pendingEmails;

    protected $hasher;

    protected static $container;

    /**
     * @var Validator
     */
    private $validator;

    private $imageHandler;

    private $configManager;

    protected Dispatcher $events;

    public function __construct(
        UserRepositoryInterface $users,
        UserAccountRepositoryInterface $accounts,
        UserGroupRepositoryInterface $groups,
        UserEmailRepositoryInterface $mails,
        PendingEmailRepositoryInterface $pendingEmails,
        UserImageHandler $imageHandler,
        Hasher $hasher,
        Validator $validator,
        ConfigManager $configManager,
        Dispatcher $events,
    ) {
        $this->users = $users;
        $this->accounts = $accounts;
        $this->groups = $groups;
        $this->emails = $mails;
        $this->hasher = $hasher;
        $this->validator = $validator;
        $this->pendingEmails = $pendingEmails;
        $this->imageHandler = $imageHandler;
        $this->configManager = $configManager;
        $this->events = $events;
    }

    public function __call($method, $parameters)
    {
        $users = $this->users();

        return call_user_func_array([
            $users,
            $method,
        ], $parameters);
    }

    public function isUseDisplayName()
    {
        return $this->configManager->getVal('user.register.use_display_name') === true;
    }

    public function isUseLoginId()
    {
        return $this->configManager->getVal('user.register.use_login_id', true) === true;
    }

    /**
     * @return UserRepository
     */
    public function users()
    {
        return $this->users;
    }

    /**
     * @return UserAccountRepository
     */
    public function accounts()
    {
        return $this->accounts;
    }

    /**
     * @return UserGroupRepository
     */
    public function groups()
    {
        return $this->groups;
    }

    /**
     * @return UserEmailRepository
     */
    public function emails()
    {
        return $this->emails;
    }

    /**
     * @return PendingEmailRepository
     */
    public function pendingEmails()
    {
        return $this->pendingEmails;
    }

    /**
     * @return User
     */
    public function create(#[SensitiveParameter] array $data)
    {
        $data['rating'] = $data['rating'] ?? Rating::USER;
        $data['status'] = $data['status'] ?? $this->configManager->getVal(
            'user.register.register_process',
            User::STATUS_ACTIVATED,
        );

        if ($this->isUseLoginId() === false) {
            $data['login_id'] = $data['email'];
        }

        if (
            isset($data['display_name']) === false
            && $this->configManager->getVal('user.register.use_display_name') === false
        ) {
            $data['display_name'] = $this->isUseLoginId() === true ? $data['login_id'] : $data['email'];
        }
        $this->validateForCreate($data);
        $this->purifyIntroduction($data);

        $userData = array_except($data, [
            'group_id',
            'password_confirmation',
            'account',
            '_token',
        ]);

        if (array_has($userData, 'password')) {
            $userData['password'] = $this->hasher->make($userData['password']);
        }
        $user = $this->users()->create($userData);

        if (isset($userData['email'])) {
            $mailData = [
                'user_id' => $user->id,
                'address' => $user->email,
            ];
            $this->emails()->create($user, $mailData);
            $pendingEmail = $this->pendingEmails()->findByUserId($user->id);

            if ($pendingEmail !== null) {
                $this->deleteEmail($pendingEmail);
            }
        }

        $config = app(ConfigManager::class)->get('user.register');
        $joinGroup = $config->get('joinGroup');
        $groupIds = array_get($data, 'group_id', []);

        if (count($groupIds) < 1 && $joinGroup != null) {
            $groupIds[] = $joinGroup;
        }

        if (count($groupIds) > 0) {
            $user->joinGroups($groupIds);
        }

        if (isset($data['account'])) {
            $accountData = $data['account'];
            $account = $this->accounts()->create($user, [
                'user_id' => $user->id,
                'account_id' => array_get($accountData, 'account_id'),
                'email' => array_get($accountData, 'email', array_get($data, 'email')),
                'provider' => array_get($accountData, 'provider'),
                'token' => array_get($accountData, 'token'),
                'token_secret' => array_get($accountData, 'token_secret'),
            ]);
            $user->accounts()->save($account);
        }

        if (isset($data['user_agree_terms'])) {
            foreach ($data['user_agree_terms'] as $termId) {
                $newTermAgree = new UserTermAgree;
                $newTermAgree->fill([
                    'user_id' => $user->id,
                    'term_id' => $termId,
                ])->save();
            }
        }

        $this->events->dispatch(new Registered($user));

        return $user;
    }

    /**
     * @param User $user
     *
     * @return User
     */
    public function update(
        UserInterface $user,
        #[SensitiveParameter]
        $userData,
    ) {
        $this->validateForUpdate($user, $userData);
        $this->purifyIntroduction($userData);

        if (! empty($userData['password'])) {
            $userData['password'] = $this->hasher->make($userData['password']);
        } else {
            unset($userData['password']);
        }

        if (array_get($userData, 'profile_img_file') !== null) {
            $profileFile = $userData['profile_img_file'];

            if ($profileFile === false) {
                $this->imageHandler->removeUserProfileImage($user);
                $userData['profile_image_id'] = null;
            } else {
                $userData['profile_image_id'] = $this->imageHandler->updateUserProfileImage(
                    $user,
                    $profileFile,
                );
            }
        }
        $groups = array_get($userData, 'group_id');
        $userData = array_except($userData, [
            'group_id',
            'profile_img_file',
        ]);
        $leavingEmailApproval = isset($userData['status'])
            && $userData['status'] !== User::STATUS_PENDING_EMAIL
            && $user->getStatus() === User::STATUS_PENDING_EMAIL;
        $user = $this->users()->update($user, $userData);

        if ($leavingEmailApproval) {
            app(RegisterTokenRepository::class)->deleteForUser($user->getId());
            $this->pendingEmails()->deleteByUserIds($user->getId());
        }

        if ($groups !== null) {
            $user->groups()->sync($groups);
        }

        return $user;
    }

    public function leave($userIds)
    {
        $users = $this->users()->whereIn('id', (array) $userIds)->with([
            'groups',
            'emails',
        ])->get();

        if ($users->contains('rating', Rating::SUPER)) {
            throw new CannotDeleteUserHavingSuperRatingException;
        }

        $this->emails()->deleteByUserIds($userIds);
        $this->pendingEmails()->deleteByUserIds($userIds);
        $this->accounts()->deleteByUserIds($userIds);

        foreach ($users as $user) {
            $user->groups()->detach();
            $user->delete();
            $this->imageHandler->removeUserProfileImage($user);
        }
    }

    public function validateForCreate(#[SensitiveParameter] array $data)
    {
        if (! isset($data['status'], $data['rating'], $data['display_name'])) {
            throw new InvalidArgumentException;
        }

        if (! isset($data['email']) && ! isset($data['account'])) {
            throw new InvalidArgumentException;
        }

        $emailIsLoginId = isset($data['email']) && $this->isUseLoginId() === false;

        if ($emailIsLoginId) {
            $this->validateEmailAddress($data['email'], usedAsLoginId: true);
        } elseif (isset($data['email'])) {
            $this->validateEmail($data['email']);
        }

        if (! $emailIsLoginId && isset($data['login_id'])) {
            $this->validateLoginId($data['login_id']);
        }

        if ($this->isUseDisplayName() === true) {
            $this->validateDisplayName($data['display_name']);
        }

        if (isset($data['account'])) {
            $account = $data['account'];

            if (! isset($account['account_id'], $account['provider'], $account['token'])) {
                throw new InvalidAccountInfoException;
            }

            if ($this->accounts()->where(array_only($account, [
                'account_id',
                'provider',
            ]))->first() !== null) {
                throw new AccountAlreadyExistsException;
            }
        }

        return true;
    }

    public function validateDisplayName(string $name, ?UserInterface $user = null)
    {
        $displayNameCaption = xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption'));
        $name = empty($name) ? null : $name;
        $displayNameRules = ['display_name'];

        if (app(ConfigManager::class)->getVal('user.register.display_name_unique') === true) {
            $displayNameRules[] = Rule::unique('user')->where(function ($query) use ($user) {
                if ($user) {
                    $query->where('id', '!=', $user->getId());
                }
            });
        }
        $this->validator->make(
            ['display_name' => $name],
            ['display_name' => $displayNameRules],
            [],
            ['display_name' => $displayNameCaption],
        )->validate();

        return true;
    }

    public function validateLoginId($loginId, ?UserInterface $user = null)
    {
        $rules = [
            'required', 'login_id',
            Rule::unique('user')->where(function ($query) use ($user) {
                if ($user) {
                    $query->where('id', '!=', $user->getId());
                }
            }),
        ];
        $this->validator->make(
            ['login_id' => $loginId],
            ['login_id' => $rules],
            ['login_id.unique' => '이미 사용 중인 아이디입니다.'],
            ['login_id' => '아이디'],
        )->validate();

        return true;
    }

    public function validateEmail($address)
    {
        return $this->validateEmailAddress($address, usedAsLoginId: false);
    }

    /**
     * @param User $user
     */
    public function validateForUpdate(
        UserInterface $user,
        #[SensitiveParameter]
        array $data,
    ) {
        if (array_get($data, 'display_name') !== null) {
            if (strcmp($user->display_name, $data['display_name']) !== 0) {
                $this->validateDisplayName($data['display_name'], $user);
            }
        }

        if (array_get($data, 'login_id') !== null) {
            if (strcmp($user->login_id, $data['login_id']) !== 0) {
                $this->validateLoginId($data['login_id'], $user);
            }
        }

        return true;
    }

    public function createGroup(array $data)
    {
        $group = $this->groups()->create($data);

        return $group;
    }

    /**
     * @param GroupInterface&Model $group
     *
     * @return GroupInterface&Model
     */
    public function updateGroup(GroupInterface $group, array $data = [])
    {
        $this->groups()->update($group, $data);

        return $group;
    }

    /**
     * @param Models\UserGroup $group
     */
    public function deleteGroup(GroupInterface $group)
    {
        return $this->groups()->delete($group);
    }

    /**
     * @param User $user
     *
     * @return Models\UserEmail|Models\PendingEmail
     */
    public function createEmail(UserInterface $user, array $data, $confirmed = true)
    {
        if ($confirmed === true) {
            $email = $this->emails()->create($user, $data);
        } else {
            $email = $this->pendingEmails()->create($user, $data);
        }

        return $email;
    }

    /**
     * @param EmailInterface&Model $email
     *
     * @return EmailInterface&Model
     */
    public function updateEmail(EmailInterface $email, array $data = [])
    {
        if ($email->isConfirmed()) {
            $this->emails()->update($email, $data);
        } else {
            $this->pendingEmails()->update($email, $data);
        }

        return $email;
    }

    /**
     * @param Models\PendingEmail|Models\UserEmail $email
     */
    public function deleteEmail(EmailInterface $email)
    {
        if ($email->isConfirmed()) {
            return $this->emails()->delete($email);
        } else {
            return $this->pendingEmails()->delete($email);
        }
    }

    /**
     * @param User $user
     *
     * @return Models\UserAccount
     */
    public function createAccount(
        UserInterface $user,
        #[SensitiveParameter]
        array $data,
    ) {
        return $this->accounts()->create($user, $data);
    }

    /**
     * @param AccountInterface&Model $account
     *
     * @return AccountInterface&Model
     */
    public function updateAccount(
        AccountInterface $account,
        #[SensitiveParameter]
        array $data = [],
    ) {
        $this->accounts()->update($account, $data);

        return $account;
    }

    public function deleteAccount($account)
    {
        $this->accounts()->delete($account);
    }

    public static function getSettingsSections()
    {
        return static::$container->get('user/settings/section') ?: [];
    }

    public static function setSettingsSections($id, $value)
    {
        static::$container->push('user/settings/section', $id, $value);
    }

    public static function getRegisterParts()
    {
        return static::$container->get('user/register/form', []);
    }

    public static function setRegisterParts($parts = [])
    {
        $keys = array_map(function ($part) {
            return $part::ID;
        }, $parts);
        static::$container->set('user/register/form', array_combine($keys, array_values($parts)));
    }

    public static function addRegisterPart($class)
    {
        static::$container->push('user/register/form', $class::ID, $class);
    }

    public static function setContainer(Container $container)
    {
        static::$container = $container;
    }

    public static function getContainer()
    {
        return static::$container;
    }

    private function purifyIntroduction(#[SensitiveParameter] array &$data): void
    {
        if (! isset($data['introduction'])) {
            return;
        }

        $this->validator->make(
            ['introduction' => $data['introduction']],
            ['introduction' => 'string'],
        )->validate();

        if (str_contains($data['introduction'], '<')) {
            $data['introduction'] = app('purifier')->purify($data['introduction']);
        }
    }

    private function validateEmailAddress($address, bool $usedAsLoginId)
    {
        if (empty($address)) {
            $address = null;
        }
        $rules = [
            'email', 'required', Rule::unique(
                'user',
                'email',
            ), Rule::unique(
                'user_account',
                'email',
            ),
        ];

        if ($usedAsLoginId) {
            $rules[] = Rule::unique('user', 'login_id');
        }
        $this->validator->make(
            ['email' => $address],
            ['email' => $rules],
            ['email.unique' => '이미 사용 중인 이메일입니다.'],
            ['email' => '이메일'],
        )->validate();

        return true;
    }
}
