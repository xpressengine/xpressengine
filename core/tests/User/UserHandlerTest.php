<?php

/**
 * Class UserHandlerTest
 *
 * @category    User
 * @package     Xpressengine\Tests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User {
    function xe_trans(
        $id = null,
        $parameters = [],
        $domain = 'messages',
        $locale = null,
    ) {
        return $id;
    }
}

namespace Xpressengine\Tests\User {
    use Illuminate\Container\Container;
    use Illuminate\Contracts\Hashing\Hasher;
    use Illuminate\Contracts\Validation\Factory;
    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Database\Eloquent\Relations\HasMany;
    use Illuminate\Events\Dispatcher;
    use Illuminate\Support\Fluent;
    use Illuminate\Translation\ArrayLoader;
    use Illuminate\Translation\Translator;
    use Illuminate\Validation\Factory as ValidationFactory;
    use Illuminate\Validation\PresenceVerifierInterface;
    use Illuminate\Validation\ValidationException;
    use Mockery;
    use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
    use Mockery\MockInterface;
    use PHPUnit\Framework\TestCase;
    use Xpressengine\Config\ConfigManager;
    use Xpressengine\Support\Exceptions\InvalidArgumentException;
    use Xpressengine\User\Models\User;
    use Xpressengine\User\Models\UserAccount;
    use Xpressengine\User\Models\UserEmail;
    use Xpressengine\User\Rating;
    use Xpressengine\User\Repositories\PendingEmailRepositoryInterface;
    use Xpressengine\User\Repositories\UserAccountRepositoryInterface;
    use Xpressengine\User\Repositories\UserEmailRepositoryInterface;
    use Xpressengine\User\Repositories\UserGroupRepositoryInterface;
    use Xpressengine\User\Repositories\UserRepositoryInterface;
    use Xpressengine\User\Repositories\VirtualGroupRepositoryInterface;
    use Xpressengine\User\UserHandler;
    use Xpressengine\User\UserImageHandler;

    /**
     * Class UserHandlerTest
     *
     * @category    User
     * @package     Xpressengine\User
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    class UserHandlerTest extends TestCase
    {
        use MockeryPHPUnitIntegration;

        public function testCreate(): void
        {
            /** @var Hasher&MockInterface $hasher */
            $hasher = $this->getHasher();
            $hasher->shouldReceive('make')->once()->with('secret')->andReturn('encrypted');

            $configManager = $this->getConfigManager();

            /** @var UserHandler&MockInterface $handler */
            $handler = $this->getHandlerMock(null, null, null, null, null, null, $hasher, null, $configManager);
            $handler->shouldReceive('validateForCreate')->withAnyArgs()->andReturn(true);

            $data = [
                'display_name' => 'foo',
                'password' => 'secret',
            ];

            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $user = $this->makeUser();
            $users->shouldReceive('create')
                ->once()
                ->with([
                    'display_name' => 'foo',
                    'password' => 'encrypted',
                    'rating' => Rating::USER,
                    'status' => User::STATUS_ACTIVATED,
                ])->andReturn($user);

            $configManager->shouldReceive('getVal')->with(
                'user.register.register_process',
                User::STATUS_ACTIVATED,
            )->andReturn(
                User::STATUS_ACTIVATED,
            );
            $configManager->shouldReceive('getVal')->with('user.register.use_display_name')->andReturn(true);

            $this->assertEquals($user, $this->createUser($handler, $configManager, $data));
        }

        public function testCreateWithEmail(): void
        {
            /** @var Hasher&MockInterface $hasher */
            $hasher = $this->getHasher();
            $hasher->shouldReceive('make')->once()->with('secret')->andReturn('encrypted');

            $configManager = $this->getConfigManager();

            /** @var UserHandler&MockInterface $handler */
            $handler = $this->getHandlerMock(null, null, null, null, null, null, $hasher, null, $configManager);
            $handler->shouldReceive('validateForCreate')->withAnyArgs()->andReturn(true);

            $data = [
                'display_name' => 'foo',
                'password' => 'secret',
                'email' => 'foo@bar.com',
            ];

            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $user = $this->makeUser();
            $user->shouldReceive('hasMacro')->andReturn(false);
            $user->shouldReceive('getAttribute')->once()->with('email')->andReturn('foo@bar.com');
            $user->shouldReceive('getAttribute')->twice()->with('id')->andReturn('baz');

            $users->shouldReceive('create')
                ->once()
                ->with([
                    'display_name' => 'foo',
                    'password' => 'encrypted',
                    'email' => 'foo@bar.com',
                    'rating' => Rating::USER,
                    'status' => User::STATUS_ACTIVATED,
                ])->andReturn($user);

            /** @var UserEmailRepositoryInterface&MockInterface $emails */
            $emails = $handler->emails();
            $email = $this->makeEmail();
            $emails->shouldReceive('create')
                ->once()
                ->with($user, [
                    'user_id' => 'baz',
                    'address' => 'foo@bar.com',
                ])
                ->andReturn($email);

            /** @var PendingEmailRepositoryInterface&MockInterface $pendingEmails */
            $pendingEmails = $handler->pendingEmails();
            $email = $this->makeEmail();
            $pendingEmails->shouldReceive('findByUserId')
                ->once()
                ->with('baz')
                ->andReturnNull();

            $configManager->shouldReceive('getVal')->with(
                'user.register.register_process',
                User::STATUS_ACTIVATED,
            )->andReturn(
                User::STATUS_ACTIVATED,
            );
            $configManager->shouldReceive('getVal')->with('user.register.use_display_name')->andReturn(true);

            $this->assertEquals($user, $this->createUser($handler, $configManager, $data));
        }

        public function testCreateWithPendingEmail(): void
        {
            /** @var Hasher&MockInterface $hasher */
            $hasher = $this->getHasher();
            $hasher->shouldReceive('make')->once()->with('secret')->andReturn('encrypted');

            $configManager = $this->getConfigManager();

            /** @var UserHandler&MockInterface $handler */
            $handler = $this->getHandlerMock(null, null, null, null, null, null, $hasher, null, $configManager);
            $handler->shouldReceive('validateForCreate')->withAnyArgs()->andReturn(true);

            $data = [
                'display_name' => 'foo',
                'password' => 'secret',
                'email' => 'foo@bar.com',
            ];

            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $user = $this->makeUser();
            $user->shouldReceive('hasMacro')->andReturn(false);
            $user->shouldReceive('getAttribute')->once()->with('email')->andReturn('foo@bar.com');
            $user->shouldReceive('getAttribute')->twice()->with('id')->andReturn('baz');

            $users->shouldReceive('create')
                ->once()
                ->with([
                    'display_name' => 'foo',
                    'password' => 'encrypted',
                    'email' => 'foo@bar.com',
                    'rating' => Rating::USER,
                    'status' => User::STATUS_ACTIVATED,
                ])->andReturn($user);

            /** @var UserEmailRepositoryInterface&MockInterface $emails */
            $emails = $handler->emails();
            $email = $this->makeEmail();
            $emails->shouldReceive('create')
                ->once()
                ->with($user, [
                    'user_id' => 'baz',
                    'address' => 'foo@bar.com',
                ])
                ->andReturn($email);

            /** @var PendingEmailRepositoryInterface&MockInterface $pendingEmails */
            $pendingEmails = $handler->pendingEmails();
            $email = $this->makeEmail();
            $pendingEmails->shouldReceive('findByUserId')
                ->once()
                ->with('baz')
                ->andReturnNull();

            $configManager->shouldReceive('getVal')->with(
                'user.register.register_process',
                User::STATUS_ACTIVATED,
            )->andReturn(
                User::STATUS_ACTIVATED,
            );
            $configManager->shouldReceive('getVal')->with('user.register.use_display_name')->andReturn(true);

            $this->assertEquals($user, $this->createUser($handler, $configManager, $data));
        }

        public function testCreateWithGroups(): void
        {
            /** @var Hasher&MockInterface $hasher */
            $hasher = $this->getHasher();
            $hasher->shouldReceive('make')->once()->with('secret')->andReturn('encrypted');

            $configManager = $this->getConfigManager();

            /** @var UserHandler&MockInterface $handler */
            $handler = $this->getHandlerMock(null, null, null, null, null, null, $hasher, null, $configManager);
            $handler->shouldReceive('validateForCreate')->withAnyArgs()->andReturn(true);

            $data = [
                'display_name' => 'foo',
                'password' => 'secret',
                'group_id' => [
                    'bar',
                    'baz',
                ],
            ];

            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $user = $this->makeUser();
            $user->shouldReceive('joinGroups')->with([
                'bar',
                'baz',
            ])->andReturnSelf();

            $users->shouldReceive('create')
                ->once()
                ->with([
                    'display_name' => 'foo',
                    'password' => 'encrypted',
                    'rating' => Rating::USER,
                    'status' => User::STATUS_ACTIVATED,
                ])
                ->andReturn($user);

            $configManager->shouldReceive('getVal')->with(
                'user.register.register_process',
                User::STATUS_ACTIVATED,
            )->andReturn(
                User::STATUS_ACTIVATED,
            );
            $configManager->shouldReceive('getVal')->with('user.register.use_display_name')->andReturn(true);

            $this->assertEquals($user, $this->createUser($handler, $configManager, $data));
        }

        public function testCreateWithAccounts(): void
        {
            /** @var Hasher&MockInterface $hasher */
            $hasher = $this->getHasher();
            $hasher->shouldReceive('make')->once()->with('secret')->andReturn('encrypted');

            $configManager = $this->getConfigManager();

            /** @var UserHandler&MockInterface $handler */
            $handler = $this->getHandlerMock(null, null, null, null, null, null, $hasher, null, $configManager);
            $handler->shouldReceive('validateForCreate')->withAnyArgs()->andReturn(true);

            $data = [
                'display_name' => 'foo',
                'password' => 'secret',
                'account' => [
                    'account_id' => 'bar',
                    'email' => 'foo@bar.com',
                    'provider' => 'baz',
                    'data' => [],
                    'token' => 'token',
                    'token_secret' => 'tokenSecret',
                ],
            ];

            $account = $this->makeAccount();

            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $user = $this->makeUser();
            $user->shouldReceive('hasMacro')->andReturn(false);
            $user->shouldReceive('getAttribute')->once()->with('id')->andReturn('baz');

            /** @var HasMany&MockInterface $hasMany */
            $hasMany = Mockery::mock(HasMany::class);

            $user->shouldReceive('accounts')->once()->andReturn($hasMany);
            $hasMany->shouldReceive('save')->once()->with($account)->andReturnSelf();

            /** @var UserAccountRepositoryInterface&MockInterface $accounts */
            $accounts = $handler->accounts();
            $accounts->shouldReceive('create')->once()->with($user, [
                'user_id' => 'baz',
                'account_id' => 'bar',
                'email' => 'foo@bar.com',
                'provider' => 'baz',
                'token' => 'token',
                'token_secret' => 'tokenSecret',
            ])->andReturn($account);

            $users->shouldReceive('create')
                ->once()
                ->with([
                    'display_name' => 'foo',
                    'password' => 'encrypted',
                    'rating' => Rating::USER,
                    'status' => User::STATUS_ACTIVATED,
                ])->andReturn($user);

            $configManager->shouldReceive('getVal')->with(
                'user.register.register_process',
                User::STATUS_ACTIVATED,
            )->andReturn(
                User::STATUS_ACTIVATED,
            );
            $configManager->shouldReceive('getVal')->with('user.register.use_display_name')->andReturn(true);

            $this->assertEquals($user, $this->createUser($handler, $configManager, $data));
        }

        public function testValidateForCreateRejectsMissingStatus(): void
        {
            $this->expectException(InvalidArgumentException::class);

            $data = [
                'rating' => Rating::USER,
                'display_name' => 'foo',
            ];

            /** @var UserHandler $handler */
            $handler = $this->getHandler();
            $handler->validateForCreate($data);
        }

        public function testValidateForCreateRequiresEmailOrAccount(): void
        {
            $this->expectException(InvalidArgumentException::class);

            $data = [
                'rating' => Rating::USER,
                'display_name' => 'foo',
                'status' => User::STATUS_ACTIVATED,
            ];

            /** @var UserHandler $handler */
            $handler = $this->getHandler();
            $handler->validateForCreate($data);
        }

        public function testEmailLoginRejectsExistingLoginIdAddress(): void
        {
            $translator = new Translator(new ArrayLoader, 'en');
            $validator = new ValidationFactory($translator);
            /** @var PresenceVerifierInterface&MockInterface $presence */
            $presence = Mockery::mock(PresenceVerifierInterface::class);
            $presence->shouldReceive('getCount')->andReturnUsing(
                static fn ($table, $column) => $table === 'user' && $column === 'login_id' ? 1 : 0,
            );
            $validator->setPresenceVerifier($presence);
            $handler = $this->getHandlerMock(validator: $validator);
            $handler->shouldReceive('isUseLoginId')->andReturn(false);
            $handler->shouldNotReceive('validateLoginId');

            try {
                $handler->validateForCreate([
                    'email' => 'name+tag@example.com',
                    'login_id' => 'name+tag@example.com',
                    'status' => User::STATUS_ACTIVATED,
                    'rating' => Rating::USER,
                    'display_name' => 'member',
                ]);
                $this->fail('An existing login identity must not be reused.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('email', $error->errors());
            }
        }

        public function testEmailLoginAllowsNonLoginIdAddress(): void
        {
            $translator = new Translator(new ArrayLoader, 'en');
            $validator = new ValidationFactory($translator);
            /** @var PresenceVerifierInterface&MockInterface $presence */
            $presence = Mockery::mock(PresenceVerifierInterface::class);
            $presence->shouldReceive('getCount')->andReturn(0);
            $validator->setPresenceVerifier($presence);
            $handler = $this->getHandlerMock(validator: $validator);
            $handler->shouldReceive('isUseLoginId')->andReturn(false);
            $handler->shouldReceive('isUseDisplayName')->andReturn(false);
            $handler->shouldNotReceive('validateLoginId');

            $this->assertTrue($handler->validateForCreate([
                'email' => 'name+tag@example.com',
                'login_id' => 'name+tag@example.com',
                'status' => User::STATUS_ACTIVATED,
                'rating' => Rating::USER,
                'display_name' => 'member',
            ]));
        }

        public function testCallMagicMethod(): void
        {
            $handler = $this->getHandler();
            /** @var UserRepositoryInterface&MockInterface $users */
            $users = $handler->users();
            $users->shouldReceive('foo')->once()->with('bar')->andReturnNull();

            $this->assertNull($handler->foo('bar'));
        }

        /**
         * @return UserRepositoryInterface&MockInterface
         */
        protected function getUsers()
        {
            return Mockery::mock(UserRepositoryInterface::class);
        }

        /**
         * @return UserAccountRepositoryInterface&MockInterface
         */
        protected function getAccounts()
        {
            return Mockery::mock(UserAccountRepositoryInterface::class);
        }

        /**
         * @return VirtualGroupRepositoryInterface&MockInterface
         */
        protected function getVgroups()
        {
            return Mockery::mock(VirtualGroupRepositoryInterface::class);
        }

        /**
         * @return UserEmailRepositoryInterface&MockInterface
         */
        protected function getMails()
        {
            return Mockery::mock(UserEmailRepositoryInterface::class);
        }

        /**
         * @return PendingEmailRepositoryInterface&MockInterface
         */
        protected function getPendingMails()
        {
            return Mockery::mock(PendingEmailRepositoryInterface::class);
        }

        /**
         * @return Hasher&MockInterface
         */
        protected function getHasher()
        {
            return Mockery::mock(Hasher::class);
        }

        /**
         * @return Factory&MockInterface
         */
        protected function getValidator()
        {
            return Mockery::mock(Factory::class);
        }

        /**
         * @return ConfigManager&MockInterface
         */
        protected function getConfigManager()
        {
            return Mockery::mock(ConfigManager::class);
        }

        /**
         * @return UserImageHandler&MockInterface
         */
        protected function getImageHander()
        {
            return Mockery::mock(UserImageHandler::class);
        }

        /**
         * @param ConfigManager&MockInterface $configManager
         */
        private function createUser(UserHandler $handler, ConfigManager $configManager, array $data)
        {
            $configManager->shouldReceive('getVal')->once()->with('user.register.use_login_id', true)->andReturn(true);
            $configManager->shouldReceive('get')->once()->with('user.register')->andReturn(
                new Fluent(['joinGroup' => null]),
            );

            $container = new Container;
            $container->instance(ConfigManager::class, $configManager);
            $previous = Container::getInstance();
            Container::setInstance($container);

            try {
                return $handler->create($data);
            } finally {
                Container::setInstance($previous);
            }
        }

        /**
         * @param null $users
         * @param null $accounts
         * @param null $groups
         * @param null $emails
         * @param null $pendingEmails
         * @param null $imageHandler
         * @param null $hasher
         * @param null $validator
         * @param null $configManager
         *
         * @return UserHandler
         */
        private function getHandler(
            $users = null,
            $accounts = null,
            $groups = null,
            $emails = null,
            $pendingEmails = null,
            $imageHandler = null,
            $hasher = null,
            $validator = null,
            $configManager = null,
        ) {
            if ($users === null) {
                /** @var UserRepositoryInterface&MockInterface $users */
                $users = $this->getUsers();
            }

            if ($accounts === null) {
                /** @var UserAccountRepositoryInterface&MockInterface $accounts */
                $accounts = $this->getAccounts();
            }

            if ($groups === null) {
                /** @var UserGroupRepositoryInterface&MockInterface $groups */
                $groups = $this->mockGroupRepository();
            }

            if ($emails === null) {
                /** @var UserEmailRepositoryInterface&MockInterface $emails */
                $emails = $this->getMails();
            }

            if ($pendingEmails === null) {
                /** @var PendingEmailRepositoryInterface&MockInterface $pendingEmails */
                $pendingEmails = $this->getPendingMails();
            }

            if ($imageHandler === null) {
                /** @var UserImageHandler&MockInterface $imageHandler */
                $imageHandler = $this->getImageHander();
            }

            if ($hasher === null) {
                /** @var Hasher&MockInterface $hasher */
                $hasher = $this->getHasher();
            }

            if ($validator === null) {
                /** @var Factory&MockInterface $validator */
                $validator = $this->getValidator();
            }

            if ($configManager === null) {
                /** @var ConfigManager&MockInterface $configManager */
                $configManager = $this->getConfigManager();
            }

            $handler = new UserHandler(
                $users,
                $accounts,
                $groups,
                $emails,
                $pendingEmails,
                $imageHandler,
                $hasher,
                $validator,
                $configManager,
                new Dispatcher,
            );

            return $handler;
        }

        /**
         * @return UserHandler&MockInterface
         */
        private function getHandlerMock(
            $users = null,
            $accounts = null,
            $groups = null,
            $emails = null,
            $pendingEmails = null,
            $imageHandler = null,
            $hasher = null,
            $validator = null,
            $configManager = null,
        ) {
            if ($users === null) {
                /** @var UserRepositoryInterface&MockInterface $users */
                $users = $this->getUsers();
            }

            if ($accounts === null) {
                /** @var UserAccountRepositoryInterface&MockInterface $accounts */
                $accounts = $this->getAccounts();
            }

            if ($groups === null) {
                /** @var UserGroupRepositoryInterface&MockInterface $groups */
                $groups = $this->mockGroupRepository();
            }

            if ($emails === null) {
                /** @var UserEmailRepositoryInterface&MockInterface $emails */
                $emails = $this->getMails();
            }

            if ($pendingEmails === null) {
                /** @var PendingEmailRepositoryInterface&MockInterface $pendingEmails */
                $pendingEmails = $this->getPendingMails();
            }

            if ($imageHandler === null) {
                /** @var UserImageHandler&MockInterface $imageHandler */
                $imageHandler = $this->getImageHander();
            }

            if ($hasher === null) {
                /** @var Hasher&MockInterface $hasher */
                $hasher = $this->getHasher();
            }

            if ($validator === null) {
                /** @var Factory&MockInterface $validator */
                $validator = $this->getValidator();
            }

            if ($configManager === null) {
                /** @var ConfigManager&MockInterface $configManager */
                $configManager = $this->getConfigManager();
            }

            /** @var UserHandler&MockInterface $handler */
            $handler = Mockery::mock(UserHandler::class, [
                $users,
                $accounts,
                $groups,
                $emails,
                $pendingEmails,
                $imageHandler,
                $hasher,
                $validator,
                $configManager,
                new Dispatcher,
            ]);
            $handler->makePartial();

            return $handler;
        }

        /**
         * @return UserGroupRepositoryInterface&MockInterface
         */
        private function mockGroupRepository()
        {
            return Mockery::mock(UserGroupRepositoryInterface::class);
        }

        /**
         * makeEmail
         *
         * @return UserEmail&MockInterface
         */
        private function makeEmail()
        {
            return Mockery::mock('\Xpressengine\User\Models\UserEmail');
        }

        /**
         * makeUser
         *
         * @return User&MockInterface
         */
        private function makeUser()
        {
            return Mockery::mock(User::class);
        }

        /**
         * @return UserAccount&MockInterface
         */
        private function makeAccount()
        {
            return Mockery::mock(UserAccount::class);
        }

        /**
         * makeQuery
         *
         * @return Builder&MockInterface
         */
        private function makeQuery()
        {
            return Mockery::mock('\Illuminate\Database\Eloquent\Builder');
        }
    }
}
