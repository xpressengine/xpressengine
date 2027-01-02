<?php

/**
 * Class StorageMigration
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
 * Class StorageMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'fileable_index' => ['fileable_id', 'created_at'],
    ];

    private const string FILES_TABLE = 'files';

    private const string FILEABLES_TABLE = 'fileables';

    private const string SITE_KEY_COLUMN = 'site_key';

    private const string DEFAULT_SITE_KEY = 'default';

    private const int SITE_KEY_LENGTH = 50;

    public function install(): void
    {
        $this->createFiles();
        $this->createFileables();

    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->hasSiteKeyColumn(self::FILES_TABLE)
            && $this->hasSiteKeyColumn(self::FILEABLES_TABLE)
            && Schema::hasColumn(self::FILEABLES_TABLE, 'editor_instance_id')
            && $this->missingLookupIndexes(self::FILEABLES_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn(self::FILES_TABLE);
        $this->ensureSiteKeyColumn(self::FILEABLES_TABLE);
        $this->ensureAttachmentSource();
        $this->ensureLookupIndexes(self::FILEABLES_TABLE, self::LOOKUP_INDEXES);
    }

    private function createFiles(): void
    {
        if (Schema::hasTable(self::FILES_TABLE)) {
            return;
        }

        Schema::create(
            table: self::FILES_TABLE,
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('file ID');

                $blueprint->string('origin_id', 36)
                    ->nullable()
                    ->comment('original file ID');

                $blueprint->string('user_id', 36)
                    ->nullable()
                    ->comment('own user ID');

                $blueprint->string('disk', 20)
                    ->comment('storage locale.');

                $blueprint->string('path')
                    ->comment('registered file path. without name');

                $blueprint->string('filename')
                    ->comment('registered file name. without extension');

                $blueprint->string('clientname')
                    ->comment('original file name');

                $blueprint->string('mime', 50)
                    ->comment('mime type');

                $blueprint->integer('size')
                    ->comment('file size');

                $blueprint->integer('use_count')
                    ->default(0)
                    ->comment('use count. how much used in the system.');

                $blueprint->integer('download_count')
                    ->default(0)
                    ->comment('download count');

                $blueprint->timestamp('created_at')
                    ->nullable()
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
                $blueprint->unique([
                    'disk',
                    'path',
                    'filename',
                ]);
                $blueprint->index('origin_id');
            },
        );
    }

    private function createFileables(): void
    {
        if (Schema::hasTable(self::FILEABLES_TABLE)) {
            $this->ensureAttachmentSource();
            $this->ensureLookupIndexes(self::FILEABLES_TABLE, self::LOOKUP_INDEXES);

            return;
        }

        Schema::create(
            table: self::FILEABLES_TABLE,
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('file_id', 36)
                    ->comment('file ID');

                $blueprint->string('fileable_id', 36)
                    ->comment('target ID. If Document uploaded a file, [fileable_id] is document ID.');
                $blueprint->string('editor_instance_id')->nullable();

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->string(self::SITE_KEY_COLUMN, self::SITE_KEY_LENGTH)
                    ->nullable()
                    ->default(self::DEFAULT_SITE_KEY)
                    ->comment('site key. for multi web site support.');

                $blueprint->index(self::SITE_KEY_COLUMN);
                $blueprint->unique([
                    'file_id',
                    'fileable_id',
                ]);
                self::addLookupIndexes($blueprint, self::LOOKUP_INDEXES);
            },
        );
    }

    private function ensureAttachmentSource(): void
    {
        if (! Schema::hasColumn(self::FILEABLES_TABLE, 'editor_instance_id')) {
            Schema::table(self::FILEABLES_TABLE, static function (Blueprint $table): void {
                $table->string('editor_instance_id')->nullable();
            });
        }
    }

    private function hasSiteKeyColumn(string $tableName): bool
    {
        return Schema::hasColumn($tableName, self::SITE_KEY_COLUMN);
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
