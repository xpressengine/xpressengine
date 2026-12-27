<?php

/**
 * Class WidgetboxMigration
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

use App\Facades\XeSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Support\Migration;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetboxMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class WidgetboxMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'WIDGETBOX_INDEX' => ['site_key', 'widgetbox_id'],
    ];

    private const string WIDGETBOX_TABLE = 'widgetbox';

    private const string WIDGETBOX_HISTORY_TABLE = 'widgetbox_history';

    private const string WIDGETBOX_SITE_KEY_COLUMN = 'site_key';

    private const string DEFAULT_SITE_KEY = 'default';

    private const string DASHBOARD_WIDGETBOX_ID = 'dashboard';

    private const string PROFILE_WIDGETBOX_ID = 'user-profile';

    public function install(): void
    {
        $this->ensureWidgetboxTable();
        $this->ensureHistoryTable();

    }

    public function installed(?string $siteKey = null): void
    {
        $siteKey ??= app()->bound('xe.site')
            ? XeSite::getCurrentSiteKey()
            : self::DEFAULT_SITE_KEY;

        if ($siteKey !== self::DEFAULT_SITE_KEY) {
            $this->init($siteKey);
        }
    }

    public function init($siteKey = self::DEFAULT_SITE_KEY): void
    {
        $siteKey ??= XeSite::getCurrentSiteKey();

        $this->registerPermissionIfMissing($siteKey);
        $this->seedDefaultWidgetboxes($siteKey);
    }

    public function checkUpdated($installedVersion = null)
    {
        return $this->hasWidgetboxSiteKey()
            && $this->siteKeyNullable('widgetbox') === false
            && $this->siteKeyNullable('widgetbox_history') === false
            && Schema::hasIndex('widgetbox', [
                'site_key',
                'id',
            ], 'primary')
            && $this->missingLookupIndexes(self::WIDGETBOX_HISTORY_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update($installedVersion = null)
    {
        // NULL을 default로 바꿀 때 충돌하는 원본은 임의로 합치지 않는다.
        if (
            Schema::hasTable('widgetbox')
            && ! Schema::hasIndex('widgetbox', [
                'site_key',
                'id',
            ], 'primary')
        ) {
            $groups = Schema::getConnection()->table('widgetbox')->select('id')->groupBy('id');

            if (Schema::hasColumn('widgetbox', 'site_key')) {
                $groups->groupByRaw('COALESCE(site_key, ?)', ['default']);
            }

            if ($groups->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Duplicate widgetbox (site_key, id). Resolve conflicts before retrying.');
            }
        }

        $this->install();

        $this->addSiteKeyToWidgetboxTable();

        if (! Schema::hasIndex('widgetbox', [
            'site_key',
            'id',
        ], 'primary')) {
            Schema::table(
                'widgetbox',
                function (Blueprint $table) {
                    if (Schema::hasIndex('widgetbox', 'primary', 'primary')) {
                        $table->dropPrimary();
                    }
    
                    $table->primary([
                        'site_key',
                        'id',
                    ]);
                }
            );
        }

        $this->ensureLookupIndexes(self::WIDGETBOX_HISTORY_TABLE, self::LOOKUP_INDEXES);
    }

    private function createHistoryTable(): void
    {
        Schema::create(
            'widgetbox_history',
            function (Blueprint $table) {
                $table->engine = 'InnoDB';

                $table->unsignedBigInteger('id', true)->comment('ID');
                $table->string('widgetbox_id', 100)->comment('widget Box ID');
                $this->addSiteKeyColumn($table);
                $table->text('content')->comment('written content');
                $table->text('options')->comment('written options');
                $table->timestamp('created_at')->nullable()->comment('created_at');

                self::addLookupIndexes($table, self::LOOKUP_INDEXES);
            }
        );
    }

    private function ensureWidgetboxTable(): void
    {
        if (! Schema::hasTable(self::WIDGETBOX_TABLE)) {
            $this->createWidgetboxBaseTable();
        }
    }

    private function createWidgetboxBaseTable()
    {
        Schema::create(
            'widgetbox',
            function (Blueprint $table) {
                $table->engine = 'InnoDB';

                $table->string('id', 100)->comment('ID');
                $table->string('title', 200)->comment('widget box title');
                $table->text('content')->comment('widget information. HTML string');
                $table->text('options')->comment('options');
                $this->addSiteKeyColumn($table);
                $table->timestamp('created_at')->nullable()->comment('created date');
                $table->timestamp('updated_at')->nullable()->comment('updated date');

                $table->index('site_key');
                $table->primary([
                    'site_key',
                    'id',
                ]);
            }
        );
    }

    private function ensureHistoryTable(): void
    {
        if (! $this->hasHistoryTable()) {
            $this->createHistoryTable();
        }
    }

    private function addSiteKeyColumn(Blueprint $table)
    {
        return $table->string(
            'site_key',
            50
        )->default('default')->comment('site key. for multi web site support.');
    }

    private function registerPermissionIfMissing(string $siteKey): void
    {
        $permissionHandler = app(PermissionHandler::class);

        if ($permissionHandler->get('widgetbox', $siteKey) === null) {
            $permissionHandler->register('widgetbox', new Grant(), $siteKey);
        }
    }

    private function seedDefaultWidgetboxes(string $siteKey): void
    {
        $widgetHandler = app(WidgetBoxHandler::class);

        $dashboardBox = $this->findWidgetboxForSite(
            $widgetHandler,
            boxId: self::DASHBOARD_WIDGETBOX_ID,
            siteKey: $siteKey,
        );

        if (! $dashboardBox instanceof Model) {
            $this->createDefaultDashboardBox($widgetHandler, $siteKey);
        }

        $profileBox = $this->findWidgetboxForSite(
            $widgetHandler,
            boxId: self::PROFILE_WIDGETBOX_ID,
            siteKey: $siteKey,
        );

        if (! $profileBox instanceof Model) {
            $this->createDefaultProfileBox($widgetHandler, $siteKey);
        }
    }

    private function findWidgetboxForSite(WidgetBoxHandler $widgetBoxHandler, string $boxId, string $siteKey): ?Model
    {
        return $widgetBoxHandler->query()
            ->where(self::WIDGETBOX_SITE_KEY_COLUMN, $siteKey)
            ->where('id', $boxId)
            ->first();
    }

    private function createDefaultDashboardBox(WidgetBoxHandler $widgetBoxHandler, string $siteKey): void
    {
        $widgetBoxHandler->create(
            [
                'id' => self::DASHBOARD_WIDGETBOX_ID,
                'title' => self::DASHBOARD_WIDGETBOX_ID,
                'content' => self::getDefaultDashboard(),
                'options' => [
                    'presenter' => XEUIPresenter::class,
                ],
            ],
            $siteKey,
        );
    }

    private function createDefaultProfileBox(WidgetBoxHandler $widgetBoxHandler, string $siteKey): void
    {
        $widgetBoxHandler->create(
            [
                'id' => self::PROFILE_WIDGETBOX_ID,
                'title' => 'User Profile',
            ],
            $siteKey,
        );
    }

    private function hasWidgetboxSiteKey(): bool
    {
        return Schema::hasColumn(
            table: self::WIDGETBOX_TABLE,
            column: self::WIDGETBOX_SITE_KEY_COLUMN,
        );
    }

    private function hasHistoryTable(): bool
    {
        return Schema::hasTable(
            table: self::WIDGETBOX_HISTORY_TABLE,
        );
    }

    private function siteKeyNullable(string $table): ?bool
    {
        foreach (Schema::getColumns($table) as $column) {
            if ($column['name'] === 'site_key') {
                return $column['nullable'];
            }
        }

        return null;
    }

    public static function getDefaultDashboard(): array
    {
        $column = static function (string $name, string $title, string $width = '4'): array {
            $id = 'widget/xpressengine@'.$name;

            return [
                'grid' => $width === '12' ? ['xs' => '12', 'md' => $width] : ['md' => $width],
                'rows' => [],
                'widgets' => [[
                    '@attributes' => [
                        'id' => $id,
                        'title' => $title,
                        'activate' => 'activate',
                        'locale' => '',
                        'skin-id' => $id.'/skin/xpressengine@default',
                    ],
                ]],
            ];
        };

        $board = $column('boardTrend', '게시물');

        if (app()->bound(PluginRegister::class)) {
            $components = app(PluginRegister::class);
            $news = 'widget/news_client@news';
            $skin = $news.'/skin/news_client@default';

            if ($components->get($news) && $components->get($skin)) {
                $board['widgets'][] = [
                    '@attributes' => [
                        'id' => $news,
                        'title' => 'News',
                        'activate' => 'activate',
                        'locale' => '',
                        'skin-id' => $skin,
                    ],
                ];
            }
        }

        $storage = $column('storageSpace', 'Storage 사용량');
        $storage['widgets'][0]['limit'] = '';

        return [
            [
                'cols' => [$column(
                    'welcomeMessage',
                    '엑스프레스엔진 환영 메시지',
                    '12'
                )],
                'options' => [],
            ],
            [
                'cols' => [
                    $column('userInfo', '최근 한달 간 가입한 사람'),
                    $board,
                    $storage,
                ],
                'options' => [],
            ],
        ];
    }

    private function addSiteKeyToWidgetboxTable(): void
    {
        foreach ([
            'widgetbox',
            'widgetbox_history',
        ] as $name) {
            $nullable = $this->siteKeyNullable($name);

            if ($nullable === null) {
                Schema::table(
                    $name,
                    function (Blueprint $table) {
                        $this->addSiteKeyColumn($table);
                    }
                );
            } elseif ($nullable) {
                Schema::getConnection()->table($name)->whereNull('site_key')->update(['site_key' => 'default']);

                Schema::table(
                    $name,
                    function (Blueprint $table) {
                        $this->addSiteKeyColumn($table)->nullable(false)->change();
                    }
                );
            }
        }
    }
}
