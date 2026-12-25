<?php

/**
 * Class TagMigration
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
 * Class TagMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'taggable_index' => ['taggable_id'],
    ];

    private const string TAGS_TABLE = 'tags';

    private const string TAGGABLES_TABLE = 'taggables';

    private const string SITE_KEY_COLUMN = 'site_key';

    private const string DEFAULT_SITE_KEY = 'default';

    private const int SITE_KEY_LENGTH = 50;

    public function install(): void
    {
        $this->createTags();
        $this->createTaggables();

    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->hasSiteKeyColumn(self::TAGS_TABLE)
            && $this->hasSiteKeyColumn(self::TAGGABLES_TABLE)
            && $this->missingLookupIndexes(self::TAGGABLES_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn(self::TAGS_TABLE);
        $this->ensureSiteKeyColumn(self::TAGGABLES_TABLE);
        $this->ensureLookupIndexes(self::TAGGABLES_TABLE, self::LOOKUP_INDEXES);
    }

    private function createTags(): void
    {
        if (Schema::hasTable(self::TAGS_TABLE)) {
            return;
        }

        Schema::create(
            table: self::TAGS_TABLE,
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('tag ID');

                $blueprint->string('instance_id')
                    ->nullable()
                    ->comment('instance ID');

                $blueprint->string('word', 100)
                    ->comment('tag');

                $blueprint->string('decomposed')
                    ->comment('decomposed. for auto complete.');

                $blueprint->integer('count')
                    ->default(0)
                    ->comment('same tag registrations count');

                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->index('instance_id');
                $blueprint->index('decomposed');
            },
        );
    }

    private function createTaggables(): void
    {
        if (Schema::hasTable(self::TAGGABLES_TABLE)) {
            $this->ensureLookupIndexes(self::TAGGABLES_TABLE, self::LOOKUP_INDEXES);

            return;
        }

        Schema::create(
            table: self::TAGGABLES_TABLE,
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->integer('tag_id')
                    ->comment('tag ID');

                $blueprint->string('taggable_id', 36)
                    ->comment('target ID. If Document saved a tag, [taggable_id] is document ID.');

                $blueprint->integer('position')
                    ->default(0)
                    ->comment('position number within same [taggable_id]');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->unique([
                    'tag_id',
                    'taggable_id',
                ]);
                self::addLookupIndexes($blueprint, self::LOOKUP_INDEXES);
            },
        );
    }

    private function hasSiteKeyColumn(string $tableName): bool
    {
        return Schema::hasColumn(
            $tableName,
            column: self::SITE_KEY_COLUMN,
        );
    }

    private function ensureSiteKeyColumn(string $tableName): void
    {
        if ($this->hasSiteKeyColumn($tableName)) {
            return;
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
