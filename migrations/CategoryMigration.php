<?php

/**
 * Class CategoryMigration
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

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Support\Migration;

/**
 * Class CategoryMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryMigration extends Migration
{
    private const string CATEGORY_TABLE = 'category';

    private const string CATEGORY_ITEM_TABLE = 'category_item';

    private const string CATEGORY_CLOSURE_TABLE = 'category_closure';

    public function install(): void
    {
        $this->createCategories();
        $this->createCategoryItems();
        $this->createCategoryClosure();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return Schema::hasColumn(self::CATEGORY_TABLE, 'site_key')
            && Schema::hasColumn(self::CATEGORY_ITEM_TABLE, 'site_key')
            && Schema::hasColumn(self::CATEGORY_CLOSURE_TABLE, 'site_key');
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn(self::CATEGORY_TABLE);
        $this->ensureSiteKeyColumn(self::CATEGORY_ITEM_TABLE);
        $this->ensureSiteKeyColumn(self::CATEGORY_CLOSURE_TABLE);
    }

    private function createCategories(): void
    {
        if (Schema::hasTable(self::CATEGORY_TABLE)) {
            return;
        }

        Schema::create(
            self::CATEGORY_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('name', 100)
                    ->comment('category name');

                $blueprint->integer('count')
                    ->default(0)
                    ->comment('The count of category item');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
            }
        );
    }

    private function createCategoryItems(): void
    {
        if (Schema::hasTable(self::CATEGORY_ITEM_TABLE)) {
            return;
        }

        Schema::create(
            self::CATEGORY_ITEM_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->integer('category_id')
                    ->comment('category ID.');

                $blueprint->integer('parent_id')
                    ->nullable()
                    ->comment('parent ID. parent category item ID.');

                $blueprint->string('word', 250)
                    ->comment('string of category item. It can be code of translation information.');

                $blueprint->text('description')
                    ->comment('description of category item. It can be code of translation information.');

                $blueprint->integer('ordering')
                    ->default(0)
                    ->comment('ordering number of category item sort.');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->index('category_id');
                $blueprint->index('parent_id');
            }
        );
    }

    private function createCategoryClosure(): void
    {
        if (Schema::hasTable(self::CATEGORY_CLOSURE_TABLE)) {
            return;
        }

        Schema::create(
            self::CATEGORY_CLOSURE_TABLE,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->bigIncrements('id')
                    ->comment('ID');

                $blueprint->bigInteger('ancestor')
                    ->comment('parent category item ID');

                $blueprint->bigInteger('descendant')
                    ->comment('child category item ID');

                $blueprint->tinyInteger('depth')
                    ->comment('depth');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->unique([
                    'ancestor',
                    'descendant',
                ]);
                $blueprint->index('ancestor');
                $blueprint->index('descendant');
            }
        );
    }

    private function ensureSiteKeyColumn(string $tableName): void
    {
        if (Schema::hasColumn($tableName, 'site_key')) {
            return;
        }

        Schema::table(
            $tableName,
            function (Blueprint $blueprint): void {
                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
            }
        );
    }
}
