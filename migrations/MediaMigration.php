<?php

/**
 * Class MediaMigration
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
 * Class MediaMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaMigration extends Migration
{
    private const string FILE_IMAGE_TABLE = 'files_image';

    private const string FILE_VIDEO_TABLE = 'files_video';

    private const string FILE_AUDIO_TABLE = 'files_audio';

    public function install(): void
    {
        $this->createImageTable();
        $this->createVideoTable();
        $this->createAudioTable();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return Schema::hasColumn(self::FILE_IMAGE_TABLE, 'site_key')
            && Schema::hasColumn(self::FILE_VIDEO_TABLE, 'site_key')
            && Schema::hasColumn(self::FILE_AUDIO_TABLE, 'site_key');
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn(self::FILE_IMAGE_TABLE);
        $this->ensureSiteKeyColumn(self::FILE_VIDEO_TABLE);
        $this->ensureSiteKeyColumn(self::FILE_AUDIO_TABLE);
    }

    private function createImageTable(): void
    {
        if (Schema::hasTable(self::FILE_IMAGE_TABLE)) {
            return;
        }

        Schema::create(
            self::FILE_IMAGE_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('file_id', 36)
                    ->comment('file ID.');

                $blueprint->string('type', 20)
                    ->nullable()
                    ->comment('thumbnail type. fit/letter/widen/heighten/stretch/spill/...');

                $blueprint->string('code', 20)
                    ->nullable()
                    ->comment('code. thumbnail type code.');

                $blueprint->integer('width')
                    ->comment('width');

                $blueprint->integer('height')
                    ->comment('height');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->index('file_id');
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

    private function createVideoTable(): void
    {
        if (Schema::hasTable(self::FILE_VIDEO_TABLE)) {
            return;
        }

        Schema::create(
            self::FILE_VIDEO_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('file_id', 36)
                    ->comment('file ID.');

                $blueprint->string('audio')
                    ->comment('audio information. JSON date type.');

                $blueprint->string('video')
                    ->comment('video information. JSON date type.');

                $blueprint->integer('playtime')
                    ->comment('play time');

                $blueprint->integer('bitrate')
                    ->comment('bit rate');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->index('file_id');
            }
        );
    }

    private function createAudioTable(): void
    {
        if (Schema::hasTable(self::FILE_AUDIO_TABLE)) {
            return;
        }

        Schema::create(
            self::FILE_AUDIO_TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('file_id', 36)
                    ->comment('file ID.');

                $blueprint->string('audio')
                    ->comment('audio information. JSON date type.');

                $blueprint->integer('playtime')
                    ->comment('play time');

                $blueprint->integer('bitrate')
                    ->comment('bit rate');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->index('site_key');
                $blueprint->index('file_id');
            }
        );
    }
}
