<?php

/**
 * Class UserMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use App\Facades\XeLang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use XeSite;
use Xpressengine\Config\ConfigManager;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Support\Migration;
use Xpressengine\User\Guard;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class UserMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UserMigration extends Migration
{
    private const string USER_TABLE = 'user';

    private const string USER_GROUP_TABLE = 'user_group';

    private const string USER_GROUP_USER_TABLE = 'user_group_user';

    private const string USER_ACCOUNT_TABLE = 'user_account';

    private const string USER_EMAIL_TABLE = 'user_email';

    private const string USER_PENDING_EMAIL_TABLE = 'user_pending_email';

    private const string USER_PASSWORD_RESETS_TABLE = 'user_password_resets';

    private const string USER_REGISTER_TOKEN_TABLE = 'user_register_token';

    private const string USER_TERMS_TABLE = 'user_terms';

    private const string USER_LOGIN_LOG_TABLE = 'user_login_log';

    private const string USER_TERM_AGREES_TABLE = 'user_term_agrees';

    private const string CONFIG_TABLE = 'config';

    private const string CONFIG_NAME_USER = 'user';

    private const string CONFIG_NAME_USER_COMMON = 'user.common';

    private const string CONFIG_NAME_USER_REGISTER = 'user.register';

    private const string CONFIG_NAME_TOGGLE_MENU = 'toggleMenu@user';

    private const string DEFAULT_SITE_KEY = 'default';

    private const string SITE_KEY_COLUMN = 'site_key';

    private const int SITE_KEY_LENGTH = 50;

    private const string LOGIN_ID_COLUMN = 'login_id';

    private const array SITE_KEY_TABLES = [
        self::USER_GROUP_TABLE,
        self::USER_TERM_AGREES_TABLE,
        self::USER_TERMS_TABLE,
    ];

    private const array USER_CONFIG_RECORDS = [
        self::CONFIG_NAME_USER => [],
        self::CONFIG_NAME_USER_COMMON => [
            'useCaptcha' => false,
            'webmasterName' => 'webmaster',
            'webmasterEmail' => 'webmaster@domain.com',
        ],
        self::CONFIG_NAME_USER_REGISTER => [
            'secureLevel' => 'low',
            'joinable' => true,
            'register_process' => 'activated',
            'term_agree_type' => 'pre',
            'display_name_unique' => false,
            'use_display_name' => true,
            'password_rules' => 'min:6|alpha|numeric|special_char',
        ],
        self::CONFIG_NAME_TOGGLE_MENU => [
            'activate' => [
                'user/toggleMenu/xpressengine@profile',
                'user/toggleMenu/xpressengine@manage',
            ],
        ],
    ];

    private const array INITIAL_USER_GROUPS = [
        [
            'name' => '정회원',
            'description' => 'default user group',
        ],
        [
            'name' => '준회원',
            'description' => 'sub user group',
        ],
    ];

    private const array DISPLAY_NAME_CAPTIONS = [
        'ko' => '닉네임',
        'en' => 'Nickname',
    ];

    private const string DEFAULT_PASSWORD_RULE_KEY = 'low';

    public function install(): void
    {
        $this->createUsers();
        $this->createUserGroups();
        $this->createGroupUsers();
        $this->createUserAccounts();
        $this->createUserEmails();
        $this->createPendingEmails();
        $this->createPasswordResets();
        $this->createRegisterTokens();
        $this->createUserTerms();
        $this->createLoginLogs();
        $this->createTermAgreements();

    }

    public function installed(?string $siteKey = self::DEFAULT_SITE_KEY): void
    {
        $siteKey ??= XeSite::getCurrentSiteKey();
        $this->seedDefaultConfigs($siteKey);
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->hasLegacyJoinConfig() === false
            && $this->hasRegisterConfig()
            && $this->hasRequiredTermsColumns()
            && $this->hasTermAgreementsTable()
            && Schema::hasColumn(self::USER_REGISTER_TOKEN_TABLE, 'user_id')
            && Schema::hasIndex(self::USER_REGISTER_TOKEN_TABLE, ['id'], 'unique')
            && $this->hasLoginIdColumn()
            && Schema::hasIndex(self::USER_TABLE, [self::LOGIN_ID_COLUMN], 'unique')
            && ! $this->hasDisplayNameUniqueIndex()
            && $this->hasSiteKeyColumns();
    }

    public function update($installedVersion = null): void
    {
        $this->createRegisterTokens();

        if ($this->hasLegacyJoinConfig()) {
            $this->mergeLegacyJoinConfig();
        }

        if ($this->hasRegisterConfig() === false) {
            $this->splitCommonConfig();
        }

        if ($this->hasRequiredTermsColumns() === false) {
            $this->addMissingTermsColumns();
            $this->normalizeTermDefaults();
        }

        if ($this->hasTermAgreementsTable() === false) {
            $this->createTermAgreements();
        }

        $this->dropDisplayNameUniqueIndex();

        if ($this->hasLoginIdColumn() === false) {
            $this->addLoginIdColumn();
        }

        if (! Schema::hasIndex(self::USER_TABLE, [self::LOGIN_ID_COLUMN], 'unique')) {
            DB::transaction(function (): void {
                $this->rebuildLoginIds();
            });
            $this->addLoginIdUniqueIndex();
        }

        $this->ensureSiteKeyColumns();
    }

    public function init(): void
    {
        $registerConfig = app(ConfigManager::class)->get(
            'user.register',
        );

        if ($registerConfig->get('joinGroup') !== null) {
            return;
        }

        $joinGroup = $this->seedInitialGroups();
        $registerConfig->set('joinGroup', $joinGroup->id);

        $registerConfig->set('display_name_caption', $this->createDisplayNameCaption());

        app(ConfigManager::class)->modify($registerConfig);

        /** @var Guard $guard */
        $guard = app('auth')->guard();
        $guard->user()->joinGroups($joinGroup);
    }

    private function createUsers(): void
    {
        if (Schema::hasTable(self::USER_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('user ID');

                $blueprint->string('display_name', 255)
                    ->comment('display name.');

                $blueprint->string('email', 255)
                    ->nullable()
                    ->comment('email');

                $blueprint->string(self::LOGIN_ID_COLUMN, 255)
                    ->unique()
                    ->comment('id');

                $blueprint->string('password', 255)
                    ->nullable()
                    ->comment('password');

                $blueprint->string('rating', 15)
                    ->default('user')
                    ->comment('user rating. guest/user/manager/super');

                $blueprint->string('status', 20)
                    ->comment('account status. activated/deactivated');

                $blueprint->text('introduction')
                    ->default(null)
                    ->nullable()
                    ->comment('user introduction');

                $blueprint->string('profile_image_id', 36)
                    ->nullable()
                    ->comment('profile image file ID');

                $blueprint->string('remember_token', 255)
                    ->nullable()
                    ->comment('token for keep login');

                $blueprint->timestamp('login_at')
                    ->nullable()
                    ->comment('login date');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->index()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->index()
                    ->comment('updated date');

                $blueprint->timestamp('password_updated_at')
                    ->nullable()
                    ->comment('password updated date');

                $blueprint->primary('id');
            },
        );
    }

    private function createUserGroups(): void
    {
        if (Schema::hasTable(self::USER_GROUP_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_GROUP_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('group ID');

                $blueprint->string('name')
                    ->comment('group name');

                $blueprint->string('description', 1_000)
                    ->comment('group description');

                $blueprint->integer('order')
                    ->default(0)
                    ->index()
                    ->comment('order number');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->index()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->comment('updated date');

                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->primary('id');
            },
        );
    }

    private function createGroupUsers(): void
    {
        if (Schema::hasTable(self::USER_GROUP_USER_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_GROUP_USER_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('group_id', 36)
                    ->comment('group ID');

                $blueprint->string('user_id', 36)
                    ->comment('user ID');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->unique([
                    'group_id',
                    'user_id',
                ]);
                $blueprint->index('group_id');
                $blueprint->index('user_id');
            },
        );
    }

    private function createUserAccounts(): void
    {
        if (Schema::hasTable(self::USER_ACCOUNT_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_ACCOUNT_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('ID');

                $blueprint->string('user_id')
                    ->comment('user ID');

                $blueprint->string('account_id')
                    ->comment('account Id');

                $blueprint->string('email')
                    ->nullable()
                    ->comment('email');

                $blueprint->char('provider', 20)
                    ->comment('OAuth provider. naver/twitter/facebook/...');

                $blueprint->string('token', 500)
                    ->comment('token');

                $blueprint->string('token_secret', 500)
                    ->comment('token secret');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->comment('updated date');

                $blueprint->primary('id');
                $blueprint->unique([
                    'provider',
                    'account_id',
                ]);
            },
        );
    }

    private function createUserEmails(): void
    {
        if (Schema::hasTable(self::USER_EMAIL_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_EMAIL_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('user_id', 36)
                    ->comment('user ID');

                $blueprint->string('address')
                    ->comment('email address');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->index()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->comment('updated date');

                $blueprint->index('user_id');
                $blueprint->index('address');
            },
        );
    }

    private function createPendingEmails(): void
    {
        if (Schema::hasTable(self::USER_PENDING_EMAIL_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_PENDING_EMAIL_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('user_id', 36)
                    ->comment('user ID');

                $blueprint->string('address')
                    ->comment('email address');

                $blueprint->string('confirmation_code')
                    ->nullable()
                    ->comment('confirmation code');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->index()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->comment('updated date');

                $blueprint->index('user_id');
                $blueprint->index('address');
            },
        );
    }

    private function createPasswordResets(): void
    {
        if (Schema::hasTable(self::USER_PASSWORD_RESETS_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_PASSWORD_RESETS_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('email')
                    ->index()
                    ->comment('email address');

                $blueprint->string('token')
                    ->index()
                    ->comment('token');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');
            },
        );
    }

    private function createRegisterTokens(): void
    {
        if (Schema::hasTable(self::USER_REGISTER_TOKEN_TABLE)) {
            $table = self::USER_REGISTER_TOKEN_TABLE;
            if (! Schema::hasIndex($table, ['id'], 'unique')) {
                // No link with an ambiguous owner can be retained safely.
                $duplicates = DB::table($table)->groupBy('id')->havingRaw('COUNT(*) > 1')->pluck('id');
                foreach ($duplicates as $id) {
                    DB::table($table)->where('id', $id)->delete();
                }
                Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->unique('id'));
            }

            if (! Schema::hasColumn($table, 'user_id')) {
                Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->string('user_id', 36)->nullable()->index());
                foreach (DB::table($table)->where('guard', 'register')->lazyById() as $token) {
                    $data = @unserialize($token->data, ['allowed_classes' => false]);
                    if (is_array($data) && is_string($data['user_id'] ?? null)) {
                        DB::table($table)->where('id', $token->id)->update(['user_id' => $data['user_id']]);
                    }
                }
            }

            return;
        }

        Schema::create(
            self::USER_REGISTER_TOKEN_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)->unique();
                $blueprint->string('user_id', 36)->nullable()->index();

                $blueprint->string('guard', 100)
                    ->comment('the guard creating token');

                $blueprint->text('data')
                    ->comment('token data');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');
            },
        );
    }

    private function createUserTerms(): void
    {
        if (Schema::hasTable(self::USER_TERMS_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_TERMS_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->string('id', 36);

                $blueprint->string('title');
                $blueprint->string('content')
                    ->nullable();

                $blueprint->string('description')
                    ->nullable();

                $blueprint->integer('order')
                    ->default(0);

                $blueprint->boolean('is_enabled')
                    ->default(false);

                $blueprint->boolean('is_require')
                    ->default(true);

                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->primary('id');
                $blueprint->engine = 'InnoDB';
            },
        );
    }

    private function createLoginLogs(): void
    {
        if (Schema::hasTable(self::USER_LOGIN_LOG_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_LOGIN_LOG_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->bigIncrements('id')
                    ->comment('row id');

                $blueprint->string('user_id', 36)
                    ->comment('user ID');

                $blueprint->string('user_agent')
                    ->comment('user agent');

                $blueprint->string('ip', 15)
                    ->comment('ip');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->index('user_id');
            },
        );
    }

    private function createTermAgreements(): void
    {
        if (Schema::hasTable(self::USER_TERM_AGREES_TABLE)) {
            return;
        }

        Schema::create(
            self::USER_TERM_AGREES_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->string('id', 36);

                $blueprint->string('user_id', 36);
                $blueprint->string('term_id', 36);
                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->softDeletes();
                $blueprint->timestamps();

                $blueprint->unique([
                    'user_id',
                    'term_id',
                ]);
                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->index('user_id');
                $blueprint->index('term_id');
            },
        );
    }

    private function seedDefaultConfigs(string $siteKey): void
    {
        foreach (self::USER_CONFIG_RECORDS as $name => $vars) {
            DB::table(self::CONFIG_TABLE)->insertOrIgnore([
                'name' => $name,
                'vars' => json_encode($vars, flags: JSON_THROW_ON_ERROR),
                'site_key' => $siteKey,
            ]);
        }
    }

    private function seedInitialGroups()
    {

        $groups = app(UserHandler::class)->groups();

        $joinGroup = null;

        foreach (self::INITIAL_USER_GROUPS as $index => $groupData) {
            $created = $groups->create($groupData);

            if ($index === 0) {
                $joinGroup = $created;
            }
        }

        return $joinGroup;
    }

    private function createDisplayNameCaption(): string
    {
        $langKey = XeLang::genUserKey();

        foreach (XeLang::getLocales() as $locale) {
            $value = self::DISPLAY_NAME_CAPTIONS[$locale] ?? 'Nickname';

            XeLang::save(
                $langKey,
                $locale,
                $value,
                multiLine: false,
            );
        }

        return $langKey;
    }

    private function hasLegacyJoinConfig(): bool
    {

        $configManager = app(ConfigManager::class);

        $configEntity = $configManager->get(
            'user.join',
        );

        return $configEntity !== null;
    }

    private function mergeLegacyJoinConfig(): void
    {

        $configManager = app(ConfigManager::class);

        $configEntity = $configManager->get(
            'user.common',
        );

        $joinConfig = $configManager->get(
            'user.join',
        );

        $commonConfigAttribute = $configEntity->getPureAll();
        $joinConfigAttribute = $joinConfig->getPureAll();

        foreach ($joinConfigAttribute as $name => $value) {
            $commonConfigAttribute[$name] = $value;
        }

        $configManager->put(
            'user.common',
            $commonConfigAttribute,
        );

        $configManager->remove(
            $joinConfig,
        );
    }

    private function hasRegisterConfig(): bool
    {

        $configManager = app(ConfigManager::class);

        $configEntity = $configManager->get(
            'user.register',
        );

        return $configEntity !== null;
    }

    private function splitCommonConfig(): void
    {

        $configManager = app(ConfigManager::class);

        $configEntity = $configManager->get(
            'user.common',
        );

        $originalCommonConfigAttribute = $configEntity->getPureAll();

        $commonConfigAttribute = [
            'useCaptcha',
            'webmasterName',
            'webmasterEmail',
        ];

        $registerConfigAttribute = array_diff_key(
            $originalCommonConfigAttribute,
            array_flip($commonConfigAttribute),
        );

        $newCommonConfigAttribute = [];

        foreach ($commonConfigAttribute as $configKey) {
            if (isset($originalCommonConfigAttribute[$configKey])) {
                $newCommonConfigAttribute[$configKey] = $originalCommonConfigAttribute[$configKey];
            }
        }

        if (isset($registerConfigAttribute['guard_forced']) && $registerConfigAttribute['guard_forced'] === true) {
            $registerConfigAttribute['register_process'] = User::STATUS_PENDING_EMAIL;
        } else {
            $registerConfigAttribute['register_process'] = User::STATUS_ACTIVATED;
        }

        unset($registerConfigAttribute['guard_forced']);

        $registerConfigAttribute['term_agree_type'] = UserRegisterHandler::TERM_AGREE_PRE;
        $registerConfigAttribute['display_name_unique'] = true;
        $registerConfigAttribute['use_display_name'] = true;
        $registerConfigAttribute['use_login_id'] = true;

        $registerConfigAttribute['dynamic_fields'] = array_keys(
            app(DynamicFieldHandler::class)->gets('user'),
        );

        $registerConfigAttribute['display_name_caption'] = $this->createDisplayNameCaption();

        $passwordRuleLevel = config(
            key: 'xe.user.password.default',
            default: self::DEFAULT_PASSWORD_RULE_KEY,
        );

        $registerConfigAttribute['password_rules'] = config(
            key: "xe.user.password.levels.{$passwordRuleLevel}",
        );

        if (isset($registerConfigAttribute['secureLevel'])) {
            unset($registerConfigAttribute['secureLevel']);
        }

        $configManager->put(
            'user.common',
            $newCommonConfigAttribute,
        );

        $configManager->set(
            'user.register',
            $registerConfigAttribute,
        );
    }

    private function hasRequiredTermsColumns(): bool
    {
        return Schema::hasColumn(self::USER_TERMS_TABLE, 'is_require')
            && Schema::hasColumn(self::USER_TERMS_TABLE, 'description');
    }

    private function addMissingTermsColumns(): void
    {
        Schema::table(
            self::USER_TERMS_TABLE,
            function (Blueprint $blueprint): void {
                if (! Schema::hasColumn(self::USER_TERMS_TABLE, 'description')) {
                    $blueprint->string('description')->after('title')->nullable();
                }
    
                if (! Schema::hasColumn(self::USER_TERMS_TABLE, 'is_require')) {
                    $blueprint->boolean('is_require')->default(true)->nullable();
                }
            }
        );
    }

    private function normalizeTermDefaults(): void
    {
        DB::table(self::USER_TERMS_TABLE)->whereNull('is_require')->update([
            'is_require' => true,
        ]);
    }

    private function hasTermAgreementsTable(): bool
    {
        return Schema::hasTable(self::USER_TERM_AGREES_TABLE);
    }

    private function dropDisplayNameUniqueIndex(): void
    {
        foreach (Schema::getIndexes(self::USER_TABLE) as $index) {
            if ($index['unique'] && $index['columns'] === ['display_name']) {
                Schema::table(
                    self::USER_TABLE,
                    static function (Blueprint $blueprint) use ($index): void {
                        $blueprint->dropUnique($index['name']);
                    }
                );
            }
        }
    }

    private function hasLoginIdColumn(): bool
    {
        return Schema::hasColumn(self::USER_TABLE, self::LOGIN_ID_COLUMN);
    }

    private function addLoginIdColumn(): void
    {
        Schema::table(
            self::USER_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->string(self::LOGIN_ID_COLUMN)->nullable()->after('email');
            }
        );
    }

    private function rebuildLoginIds(): void
    {
        $this->seedLoginIdsFromEmail();

        $duplicateEmails = $this->findDuplicateLoginIds();

        foreach ($duplicateEmails as $duplicateEmail) {
            $this->appendDuplicateLoginSuffix(
                $duplicateEmail->login_id,
            );
        }
    }

    private function seedLoginIdsFromEmail(): void
    {
        $users = DB::table(self::USER_TABLE)
            ->where(static function ($query): void {
                $query->whereNull(self::LOGIN_ID_COLUMN)->orWhere(self::LOGIN_ID_COLUMN, '');
            })
            ->orderBy('created_at')->orderBy('id')->cursor();

        foreach ($users as $user) {
            $base = str_replace('.', '', explode('@', (string) $user->email, 2)[0]);

            if ($base === '') {
                $base = 'user'.str_replace('-', '', (string) $user->id);
            }
            $candidate = mb_substr($base, 0, 255);
            $suffix = 0;

            while (DB::table(self::USER_TABLE)->where(
                self::LOGIN_ID_COLUMN,
                $candidate
            )->exists()) {
                $number = (string) ++$suffix;
                $candidate = mb_substr($base, 0, 255 - strlen($number)).$number;
            }
            DB::table(self::USER_TABLE)->where('id', $user->id)->update([
                self::LOGIN_ID_COLUMN => $candidate,
            ]);
        }
    }

    private function findDuplicateLoginIds(): Collection
    {
        return DB::table(self::USER_TABLE)
            ->select(self::LOGIN_ID_COLUMN)
            ->groupBy(self::LOGIN_ID_COLUMN)
            ->havingRaw('COUNT(*) > 1')
            ->get();
    }

    private function appendDuplicateLoginSuffix(string $baseLoginId): void
    {
        $ids = DB::table(self::USER_TABLE)
            ->where(self::LOGIN_ID_COLUMN, $baseLoginId)
            ->orderBy('created_at')->orderBy('id')->pluck('id');

        foreach ($ids as $index => $id) {
            if ($index === 0) {
                continue;
            }

            $suffix = $index;
            do {
                $number = (string) $suffix++;
                $candidate = mb_substr($baseLoginId, 0, 255 - strlen($number)).$number;
            } while (DB::table(self::USER_TABLE)->where(
                self::LOGIN_ID_COLUMN,
                $candidate
            )->exists());
            DB::table(self::USER_TABLE)->where('id', $id)->update([
                self::LOGIN_ID_COLUMN => $candidate,
            ]);
        }
    }

    private function addLoginIdUniqueIndex(): void
    {
        Schema::table(
            self::USER_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->string(self::LOGIN_ID_COLUMN)->nullable(false)->change();
                $blueprint->unique(self::LOGIN_ID_COLUMN);
            }
        );
    }

    private function hasSiteKeyColumns(): bool
    {
        foreach (self::SITE_KEY_TABLES as $tableName) {
            if ($this->hasSiteKeyColumn($tableName) === false) {
                return false;
            }
        }

        return true;
    }

    private function ensureSiteKeyColumns(): void
    {
        foreach (self::SITE_KEY_TABLES as $tableName) {
            if ($this->hasSiteKeyColumn($tableName)) {
                continue;
            }

            Schema::table(
                table: $tableName,
                callback: function (Blueprint $blueprint): void {
                    $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                        ->nullable()
                        ->default(self::DEFAULT_SITE_KEY)
                        ->comment('site key. for multi web site support.');

                    $blueprint->index(self::SITE_KEY_COLUMN);
                },
            );
        }
    }

    private function hasSiteKeyColumn(string $tableName): bool
    {
        return Schema::hasColumn($tableName, self::SITE_KEY_COLUMN);
    }

    private function hasDisplayNameUniqueIndex(): bool
    {
        return Schema::hasIndex(self::USER_TABLE, ['display_name'], 'unique');
    }
}
