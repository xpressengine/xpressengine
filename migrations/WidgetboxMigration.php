<?php

/**
 * WidgetboxMigration.php
 *
 * PHP version 7
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Migrations;

use Illuminate\Database\Schema\Blueprint;
use RuntimeException;
use Schema;
use XeSite;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Support\Migration;

/**
 * Class WidgetboxMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class WidgetboxMigration extends Migration
{
    /**
     * Run when install the application.
     *
     * @return void
     */
    public function install()
    {
        if (! Schema::hasTable('widgetbox')) {
            $this->createWidgetboxTable();
        }

        if (! Schema::hasTable('widgetbox_history')) {
            $this->createHistoryTable();
        }
    }

    public function installed($siteKey = 'default')
    {
        $siteKey = $siteKey == null ? XeSite::getCurrentSiteKey() : $siteKey;

        if ($siteKey !== 'default') {
            $this->init($siteKey);
        }
    }

    /**
     * Run after service activation.
     *
     * @return void
     */
    public function init($site_key = 'default')
    {
        $site_key = $site_key == null ? XeSite::getCurrentSiteKey() : $site_key;

        /** @var PermissionHandler $permission */
        $permission = app('xe.permission');

        if ($permission->get('widgetbox', $site_key) === null) {
            $permission->register('widgetbox', new Grant, $site_key);
        }

        $handler = app('xe.widgetbox');

        $ids = $handler->query()->where('site_key', $site_key)
            ->whereIn('id', [
                'dashboard',
                'user-profile',
            ])->pluck('id');

        if (! $ids->contains('dashboard')) {
            $handler->create([
                'id' => 'dashboard',
                'title' => 'dashboard',
                'content' => self::getDefaultDashboard(),
                'options' => ['presenter' => \Xpressengine\Widget\Presenters\XEUIPresenter::class],
            ], $site_key);
        }

        if (! $ids->contains('user-profile')) {
            $handler->create([
                'id' => 'user-profile',
                'title' => 'User Profile',
            ], $site_key);
        }
    }

    /**
     * check updated
     *
     * @param null $installedVersion installed version
     *
     * @return bool
     */
    public function checkUpdated($installedVersion = null)
    {
        return $this->siteKeyNullable('widgetbox') === false
            && $this->siteKeyNullable('widgetbox_history') === false
            && Schema::hasIndex('widgetbox', [
                'site_key',
                'id',
            ], 'primary')
            && Schema::hasIndex('widgetbox_history', [
                'site_key',
                'widgetbox_id',
            ]);
    }

    /**
     * run update
     *
     * @param null $installedVersion installed version
     *
     * @return void
     */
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

        foreach ([
            'widgetbox',
            'widgetbox_history',
        ] as $name) {
            $nullable = $this->siteKeyNullable($name);

            if ($nullable === null) {
                Schema::table($name, function (Blueprint $table) {
                    $this->siteKey($table);
                });
            } elseif ($nullable) {
                Schema::getConnection()->table($name)->whereNull('site_key')->update(['site_key' => 'default']);

                Schema::table($name, function (Blueprint $table) {
                    $this->siteKey($table)->nullable(false)->change();
                });
            }
        }

        if (! Schema::hasIndex('widgetbox', [
            'site_key',
            'id',
        ], 'primary')) {
            Schema::table('widgetbox', function (Blueprint $table) {
                if (Schema::hasIndex('widgetbox', 'primary', 'primary')) {
                    $table->dropPrimary();
                }

                $table->primary([
                    'site_key',
                    'id',
                ]);
            });
        }

        if (! Schema::hasIndex('widgetbox_history', [
            'site_key',
            'widgetbox_id',
        ])) {
            Schema::table('widgetbox_history', function (Blueprint $table) {
                $table->index([
                    'site_key',
                    'widgetbox_id',
                ]);
            });
        }
    }

    /**
     * Get the widget-box data for the dashboard.
     *
     * @return array
     */
    public static function getDefaultDashboard()
    {
        return json_decode(
            '[[{"grid":{"md":6,"xs":"12"},"rows":[],"widgets":[{"@attributes":{"id":"widget\/xpressengine@systemInfo","title":"System Info","skin-id":"widget\/xpressengine@systemInfo\/skin\/xpressengine@default"},"skin":""}]},{"grid":{"md":6,"xs":"12"},"rows":[],"widgets":[{"@attributes":{"id":"widget\/xpressengine@storageSpace","title":"Storage \uc0ac\uc6a9\ub7c9","skin-id":"widget\/xpressengine@storageSpace\/skin\/xpressengine@default"},"limit":"5","skin":""}]}],[{"grid":{"md":"6","xs":"12"},"rows":[],"widgets":[{"@attributes":{"id":"widget\/xpressengine@contentInfo","title":"Content Info","skin-id":"widget\/xpressengine@contentInfo\/skin\/xpressengine@default"}}]},{"grid":{"md":"6","xs":"12"},"rows":[],"widgets":[{"@attributes":{"id":"widget\/news_client@news","title":"News","skin-id":"widget\/news_client@news\/skin\/news_client@default"}}]}]]',
            true,
        );
    }

    /**
     * create widget history table
     *
     * @return void
     */
    public function createHistoryTable()
    {
        Schema::create('widgetbox_history', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->unsignedBigInteger('id', true)->comment('ID');
            $table->string('widgetbox_id', 100)->comment('widget Box ID');
            $this->siteKey($table);
            $table->text('content')->comment('written content');
            $table->text('options')->comment('written options');
            $table->timestamp('created_at')->nullable()->comment('created_at');

            $table->index([
                'site_key',
                'widgetbox_id',
            ], 'WIDGETBOX_INDEX');
        });
    }

    private function createWidgetboxTable()
    {
        Schema::create('widgetbox', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->string('id', 100)->comment('ID');
            $table->string('title', 200)->comment('widget box title');
            $table->text('content')->comment('widget information. HTML string');
            $table->text('options')->comment('options');
            $this->siteKey($table);
            $table->timestamp('created_at')->nullable()->comment('created date');
            $table->timestamp('updated_at')->nullable()->comment('updated date');

            $table->index('site_key');
            $table->primary([
                'site_key',
                'id',
            ]);
        });
    }

    private function siteKey(Blueprint $table)
    {
        return $table->string('site_key', 50)->default('default')->comment('site key. for multi web site support.');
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
}
