<?php

/**
 * Class UserServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Skins\User\AuthSkin;
use App\Skins\User\ProfileSkin;
use App\Skins\User\SettingsSkin;
use App\ToggleMenus\User\UserManagementToggleMenu;
use App\ToggleMenus\User\UserProfileToggleMenu;
use Closure;
use Exception;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use SensitiveParameter;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Foundation\Application;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Thumbnailer;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Register\Container;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Storage\Storage;
use Xpressengine\User\EmailBroker;
use Xpressengine\User\Guard;
use Xpressengine\User\Middleware\Admin;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Models\PendingEmail;
use Xpressengine\User\Models\Term;
use Xpressengine\User\Models\UnknownUser;
use Xpressengine\User\Models\User;
use Xpressengine\User\Models\UserAccount;
use Xpressengine\User\Models\UserEmail;
use Xpressengine\User\Models\UserGroup;
use Xpressengine\User\Parts\AgreementPart;
use Xpressengine\User\Parts\CaptchaPart;
use Xpressengine\User\Parts\DefaultPart;
use Xpressengine\User\Parts\DynamicFieldPart;
use Xpressengine\User\Parts\RegisterFormPart;
use Xpressengine\User\PasswordValidator;
use Xpressengine\User\Repositories\PendingEmailRepository;
use Xpressengine\User\Repositories\PendingEmailRepositoryInterface;
use Xpressengine\User\Repositories\RegisterTokenRepository;
use Xpressengine\User\Repositories\TermsRepository;
use Xpressengine\User\Repositories\UserAccountRepository;
use Xpressengine\User\Repositories\UserAccountRepositoryInterface;
use Xpressengine\User\Repositories\UserEmailRepository;
use Xpressengine\User\Repositories\UserEmailRepositoryInterface;
use Xpressengine\User\Repositories\UserGroupRepository;
use Xpressengine\User\Repositories\UserGroupRepositoryInterface;
use Xpressengine\User\Repositories\UserRepository;
use Xpressengine\User\Repositories\UserRepositoryInterface;
use Xpressengine\User\Repositories\VirtualGroupRepository;
use Xpressengine\User\Repositories\VirtualGroupRepositoryInterface;
use Xpressengine\User\TermsHandler;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserImageHandler;
use Xpressengine\User\UserProvider;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class UserServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot(
        Config $config,
        Router $router,
        Dispatcher $events,
        PluginRegister $plugins,
        Container $register,
        SkinHandler $skins,
    ) {
        $this->setModels();
        $defaultImage = $config->get('xe.user.profileImage.default');
        Guest::setName($config->get('xe.user.guest.name'));
        Guest::setDefaultProfileImage($defaultImage);
        UnknownUser::setName($config->get('xe.user.unknown.name'));
        UnknownUser::setDefaultProfileImage($defaultImage);

        $this->setProfileImageResolverOfUser($config);

        // register default user skin
        $this->registerDefaultSkins($plugins);

        $this->registerSettingsPermissions($events, $register);

        // register admin middleware
        $router->aliasMiddleware('admin', Admin::class);

        // register toggle menu
        $this->registerToggleMenu($plugins);

        UserHandler::setContainer($register);
        // add RegiserForm
        $this->addRegisterFormParts($skins);
        $this->addUserSettingSection($skins);

        $this->app->resolving('mailer', function ($mailer) {
            $config = $this->app->make(ConfigManager::class)->get('user.common');

            if (! empty($config->get('webmasterEmail'))) {
                $mailer->alwaysFrom($config->get('webmasterEmail'), $config->get('webmasterName'));
            }
        });

        $events->listen('Illuminate\Auth\Events\Login', function ($event) {
            if (method_exists($event->user, 'setLoginTime')) {
                $event->user->setLoginTime();
                $event->user->save();
            }
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->registerHandler();
        $this->registerRepositories();

        $this->registerTokenRepository();
        $this->registerEmailBroker();

        $this->registerImageHandler();

        $this->registerTerms();
        $this->registerPasswordValidator();

        $this->registerUserRegisterHandler();

        // register validation extension for email prefix
        $this->extendValidator($this->app->make(Config::class));

        $this->extendAuth();
    }

    public static function allowInstallValue($value): bool
    {
        return true;
    }

    public static function validDisplayName($value): bool
    {
        if (
            (
                ! is_string($value)
                && ! is_numeric($value)
            )
            || str_contains($value, '  ')
        ) {
            return false;
        }

        $length = mb_strlen($value);
        $minimum = strlen($value) === $length ? 3 : 2;

        return $length >= $minimum && preg_match(
            '/^[\pL\pM\pN][. \pL\pM\pN_-]*[\pL\pM\pN]$/u',
            $value
        );
    }

    public static function validLoginId($value): bool
    {
        $length = strlen($value);

        return $length >= 5
            && $length <= 20
            && ! str_contains($value, ' ')
            && preg_match('/[a-z0-9][a-z0-9-_][a-z0-9-_][a-z0-9-_]+[a-z0-9]+/', $value);
    }

    /**
     * Register the email broker instance.
     *
     * @return void
     */
    protected function registerEmailBroker()
    {
        $this->app->singleton(
            'xe.auth.email',
            function ($app) {
                return new EmailBroker($app[UserHandler::class]);
            },
        );
        $this->app->alias('xe.auth.email', EmailBroker::class);
    }

    /**
     * Register the token repository implementation.
     *
     * @return void
     */
    protected function registerTokenRepository()
    {
        // register register-token repository
        $this->app->singleton(
            RegisterTokenRepository::class,
            function ($app) {
                $connection = $app[DatabaseHandler::class]->connection();

                // The database token repository is an implementation of the token repository
                // interface, and is responsible for the actual storing of auth tokens and
                // their e-mail addresses. We will inject this table and hash key to it.
                $table = $app['config']['auth.register.table'];

                $keygen = $app[Keygen::class];

                $expire = $app['config']->get('auth.register.expire', 10_080);

                return new RegisterTokenRepository($connection, $keygen, $table, $expire);
            }
        );

        $this->app->alias(RegisterTokenRepository::class, 'xe.user.register.tokens');
    }

    /**
     * Register the toggle menu.
     *
     * @return void
     */
    protected function registerToggleMenu(PluginRegister $register)
    {
        $register->add(UserProfileToggleMenu::class);
        $register->add(UserManagementToggleMenu::class);
    }

    /**
     * Register repositories.
     *
     * @return void
     */
    protected function registerRepositories()
    {
        $this->registerUserRepository();
        $this->registerAccountRepository();
        $this->registerGroupRepository();
        $this->registerVirtualGroupRepository();
        $this->registerMailRepository();

        $this->registerTermsRepository();
    }

    /**
     * Register the us repository.
     *
     * @return void
     */
    protected function registerUserRepository()
    {
        $this->app->singleton(
            UserRepositoryInterface::class,
            function ($app) {
                return new UserRepository();
            }
        );

        $this->app->alias(UserRepositoryInterface::class, 'xe.users');
    }

    /**
     * Register the group repository.
     *
     * @return void
     */
    protected function registerGroupRepository()
    {
        $this->app->singleton(
            UserGroupRepositoryInterface::class,
            function ($app) {
                return new UserGroupRepository();
            }
        );

        $this->app->alias(UserGroupRepositoryInterface::class, 'xe.user.groups');
    }

    /**
     * Register the virtual group repository.
     *
     * @return void
     */
    protected function registerVirtualGroupRepository()
    {
        $this->app->singleton(
            VirtualGroupRepositoryInterface::class,
            function ($app) {
                $vGroups = $app['config']->get('xe.group.virtualGroup.all');
                $getter = $app['config']->get('xe.group.virtualGroup.getByUser');

                return new VirtualGroupRepository(
                    $app[UserRepositoryInterface::class],
                    $vGroups === null ? [] : $vGroups(),
                    $getter === null ? static fn () => [] : Closure::fromCallable($getter),
                );
            }
        );

        $this->app->alias(VirtualGroupRepositoryInterface::class, 'xe.user.virtualGroups');
    }

    /**
     * Determine if the application is installed.
     *
     * @return bool
     */
    protected function isInstalled()
    {
        /** @var Application $app */
        $app = $this->app;

        return file_exists($app->getInstalledPath());
    }

    /**
     * Add form parts to the user register.
     *
     * @return void
     */
    protected function addRegisterFormParts(SkinHandler $skins)
    {
        RegisterFormPart::setSkinResolver($skins);
        RegisterFormPart::setContainer($this->app);

        UserHandler::addRegisterPart(DefaultPart::class);
        UserHandler::addRegisterPart(DynamicFieldPart::class);
        UserHandler::addRegisterPart(AgreementPart::class);
        UserHandler::addRegisterPart(CaptchaPart::class);
    }

    /**
     * Set the section to the user setting.
     *
     * @return void
     */
    protected function addUserSettingSection(SkinHandler $skins)
    {
        UserHandler::setSettingsSections('settings', [
            'title' => 'xe::defaultSettings',
            'content' => function ($user) use ($skins) {
                // dynamic field
                $fieldTypes = array_filter($this->app->make(DynamicFieldHandler::class)->gets('user'), function ($field) {
                    return $field->getConfig()->get('use');
                });

                $this->app->make(FrontendHandler::class)->js(
                    [
                        'assets/core/xe-ui-component/js/xe-form.js',
                        'assets/core/xe-ui-component/js/xe-page.js',
                    ],
                )->load();

                expose_trans('xe::isYourCurrentDisplayName');
                expose_trans('xe::inputUserDisplayName');

                $skin = $skins->getAssignedSkinEntity('user/settings');

                return $skin->setView('edit')->setData([
                    'user' => $user,
                    'fieldTypes' => $fieldTypes,
                ]);
            },
        ]);
    }

    /**
     * register UserRegisterHandler
     *
     * @return void
     */
    protected function registerUserRegisterHandler()
    {
        $this->app->singleton(
            UserRegisterHandler::class,
            function () {
                return new UserRegisterHandler();
            }
        );

        $this->app->alias(UserRegisterHandler::class, 'xe.user_register');
    }

    /**
     * Register the image handler for the user.
     *
     * @return void
     */
    private function registerImageHandler()
    {
        $this->app->singleton(
            'xe.user.image',
            function ($app) {

                $profileImgConfig = config('xe.user.profileImage');

                return new UserImageHandler(
                    $app[Storage::class],
                    $app[MediaManager::class],
                    function () {
                        return Thumbnailer::getManager();
                    },
                    $profileImgConfig,
                );
            },
        );
        $this->app->alias('xe.user.image', UserImageHandler::class);
    }

    /**
     * Register the use handler.
     *
     * @return void
     */
    private function registerHandler()
    {
        $this->app->singleton(
            UserHandler::class,
            function ($app) {
                $proxyClass = $app[InterceptionHandler::class]->proxy(UserHandler::class, 'XeUser');

                $userHandler = new $proxyClass(
                    $app[UserRepositoryInterface::class],
                    $app[UserAccountRepositoryInterface::class],
                    $app[UserGroupRepositoryInterface::class],
                    $app[UserEmailRepositoryInterface::class],
                    $app[PendingEmailRepositoryInterface::class],
                    $app[UserImageHandler::class],
                    $app['hash'],
                    $app['validator'],
                    $app[ConfigManager::class],
                    $app['events'],
                );

                return $userHandler;
            }
        );

        $this->app->alias(UserHandler::class, 'xe.user');
    }

    /**
     * Register the term handler.
     *
     * @return void
     */
    private function registerTerms()
    {
        $this->app->singleton(
            TermsHandler::class,
            function ($app) {
                return new TermsHandler($app[TermsRepository::class]);
            }
        );

        $this->app->alias(TermsHandler::class, 'xe.terms');
    }

    /**
     * Register the password validator.
     *
     * @return void
     */
    private function registerPasswordValidator()
    {
        $this->app->singleton(
            'xe.password.validator',
            function ($app) {
                return new PasswordValidator($app);
            }
        );
        $this->app->alias('xe.password.validator', PasswordValidator::class);
    }

    /**
     * register the account repository.
     *
     * @return void
     */
    private function registerAccountRepository()
    {
        $this->app->singleton(
            UserAccountRepositoryInterface::class,
            function ($app) {
                return new UserAccountRepository();
            }
        );

        $this->app->alias(UserAccountRepositoryInterface::class, 'xe.user.accounts');
    }

    /**
     * Register the mail repository.
     *
     * @return void
     */
    private function registerMailRepository()
    {
        $this->app->singleton(
            UserEmailRepositoryInterface::class,
            function ($app) {
                return new UserEmailRepository();
            }
        );

        $this->app->alias(UserEmailRepositoryInterface::class, 'xe.user.emails');

        $this->app->singleton(
            PendingEmailRepositoryInterface::class,
            function ($app) {
                return new PendingEmailRepository();
            }
        );

        $this->app->alias(PendingEmailRepositoryInterface::class, 'xe.user.pendingEmails');
    }

    /**
     * Register the term repository.
     *
     * @return void
     */
    private function registerTermsRepository()
    {
        $this->app->singleton(
            TermsRepository::class,
            function ($app) {
                return new TermsRepository();
            }
        );
    }

    /**
     * Set the model to the repository
     *
     * @return void
     */
    private function setModels()
    {
        UserRepository::setModel(User::class);
        UserAccountRepository::setModel(UserAccount::class);
        UserGroupRepository::setModel(UserGroup::class);
        UserEmailRepository::setModel(UserEmail::class);
        PendingEmailRepository::setModel(PendingEmail::class);
        TermsRepository::setModel(Term::class);
    }

    /**
     * Register a custom driver creator to Auth.
     *
     * @return void
     */
    private function extendAuth()
    {
        $this->callAfterResolving('auth', function (AuthManager $auth): void {
            $auth->extend('xe', function ($app, $name, $config) use ($auth) {
                $adminAuth = $app['config']->get('auth.admin');
                $proxyClass = $app[InterceptionHandler::class]->proxy(Guard::class, 'Auth');
                $provider = $auth->createUserProvider($config['provider']);

                $guard = new $proxyClass(
                    $name,
                    $provider,
                    $app['session.store'],
                    $adminAuth,
                    $app['request'],
                    $app['config']->get('hashing.rehash_on_login', true),
                );

                if (method_exists($guard, 'setCookieJar')) {
                    $guard->setCookieJar($app['cookie']);
                }

                if (method_exists($guard, 'setDispatcher')) {
                    $guard->setDispatcher($app['events']);
                }

                if (method_exists($guard, 'setRequest')) {
                    $guard->setRequest($app->refresh('request', $guard, 'setRequest'));
                }

                return $guard;
            });

            $auth->provider('xe', function ($app, $config) {
                return new UserProvider($app['hash'], $config['model'], $app['events']);
            });
        });
    }

    /**
     * Register a display name validation to config.
     *
     * @return void
     */
    private function configValidation(Config $config)
    {
        // 설정 캐시에 저장할 수 있도록 클로저 대신 메서드를 등록한다.
        $installed = $this->isInstalled();
        $config->set([
            'xe.user.displayName.validate' => [
                self::class,
                $installed ? 'validDisplayName' : 'allowInstallValue',
            ],
            'xe.user.loginId.validate' => [
                self::class,
                $installed ? 'validLoginId' : 'allowInstallValue',
            ],
        ]);
    }

    /**
     * Register validations for the user.
     *
     * @return void
     */
    private function extendValidator(Config $config)
    {
        $this->configValidation($config);

        $this->app->resolving('validator', function ($validator) use ($config) {
            // 표시이름 validation 추가
            /** @var callable $displayNameValidate */
            $displayNameValidate = $config->get('xe.user.displayName.validate');

            $validator->extend(
                'display_name',
                function ($attribute, $value, $parameters) use ($displayNameValidate) {
                    return $displayNameValidate($value);
                },
                xe_trans(
                    'xe::validationDisplayName',
                    ['attribute' => xe_trans($this->app->make(ConfigManager::class)->getVal('user.register.display_name_caption'))],
                ),
            );

            // loginId validation 추가
            $loginIdValidate = $config->get('xe.user.loginId.validate');

            $validator->extend(
                'login_id',
                function ($attribute, $value, $parameters) use ($loginIdValidate) {
                    return $loginIdValidate($value);
                },
                xe_trans('xe::validationLoginId'),
            );

            $validator->extend('xe_password', function ($attribute, #[SensitiveParameter] $value, $parameters) {
                return $this->app->make(PasswordValidator::class)->handle($value);
            });

            $validator->replacer('xe_password', function () {
                return $this->app->make(PasswordValidator::class)->getMessage();
            });
        });
    }

    /**
     * Register skins for the user.
     *
     * @return void
     */
    private function registerDefaultSkins(PluginRegister $pluginRegister)
    {
        $pluginRegister->add(AuthSkin::class);
        $pluginRegister->add(SettingsSkin::class);
        $pluginRegister->add(ProfileSkin::class);
    }

    /**
     * Register permissions for the user setting.
     *
     * @return void
     */
    private function registerSettingsPermissions(Dispatcher $events, Container $register)
    {
        $events->listen(RouteMatched::class, function () use ($register) {

            $permissions = [
                'user.list' => [
                    'title' => xe_trans('xe::accessUserList'),
                    'tab' => xe_trans('xe::user'),
                ],
                'user.edit' => [
                    'title' => xe_trans('xe::editUserInfo'),
                    'tab' => xe_trans('xe::user'),
                ],
            ];

            foreach ($permissions as $id => $permission) {
                $register->push('settings/permission', $id, $permission);
            }
        });
    }

    /**
     * Set the profile image resolver to the user object.
     *
     * @return void
     */
    private function setProfileImageResolverOfUser(Config $config)
    {
        User::setProfileImageResolver(
            function ($imageId) use ($config) {
                $default = $config->get('xe.user.profileImage.default');
                $storage = $this->app->make(Storage::class);
                $media = $this->app->make(MediaManager::class);

                try {
                    if ($imageId !== null) {
                        /** @var Storage $storage */
                        $file = $storage->find($imageId);

                        if ($file !== null) {
                            /** @var MediaManager $media */
                            $mediaFile = $media->make($file);

                            return asset($mediaFile->url());
                        }
                    }
                } catch (Exception) {
                }

                return asset($default);
            },
        );
    }
}
