<?php

/**
 * Class MediaLibraryMigration
 *
 * @category    MediaLibrary
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @copyright 2020 Copyright (C) XEHub. <https://www.xpressengine.com/>
 * @license http://www.gnu.org/licenses/old-licenses/lgpl-2.1.html LGPL-2.1
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use XeSite;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;
use Xpressengine\MediaLibrary\Models\MediaLibraryFolder;
use Xpressengine\Storage\Actions\FileAttachmentAction;
use Xpressengine\Storage\Models\File;
use Xpressengine\Support\Migration;

/**
 * Class MediaLibraryMigration
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryMigration extends Migration
{
    public function __construct(
        private readonly string $fileTableName = 'media_library_files',
        private readonly string $folderTableName = 'media_library_folders',
        private readonly string $closureTableName = 'media_library_folder_closure',
    ) {
    }

    public function install(): void
    {
        $this->createUploadSessions();

        if (! $this->tableExists($this->fileTableName)) {
            $this->createMediaFileTable();
        }

        if (! $this->tableExists($this->folderTableName)) {
            $this->createMediaFolderTable();
        }

        if (! $this->tableExists($this->closureTableName)) {
            $this->createMediaClosureTable();
        }
    }

    public function installed(string $siteKey = 'default'): void
    {
        if (! $this->isStoredConfig($siteKey)) {
            $this->seedConfig($siteKey);
        }

    }

    public function init(): void
    {
        if (! $this->isStoredRootFolder()) {
            $this->createRootFolder();
        }
    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->isStoredConfig()
            && Schema::hasTable('media_uploads')
            && $this->tablesExist()
            && $this->isStoredRootFolder()
            && $this->hasOriginFileIdColumn()
            && $this->isEveryFileBound()
            && Schema::hasColumn($this->fileTableName, 'site_key')
            && Schema::hasColumn($this->folderTableName, 'site_key')
            && $this->isColumnNullable($this->folderTableName, 'parent_id');
    }

    public function update($installedVersion = null): void
    {
        $this->createUploadSessions();
        $this->migrateFileTable();
        $this->migrateFolderTable();
        $this->migrateClosureTable();

        if (! $this->isStoredConfig()) {
            $this->seedConfig();
        }

        if (! $this->isStoredRootFolder()) {
            $this->createRootFolder();
        }

        if (! $this->isEveryFileBound()) {
            $this->bindFilesToMediaLibrary();
        }
    }

    private function createUploadSessions(): void
    {
        if (! Schema::hasTable('media_uploads')) {
            Schema::create('media_uploads', static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->char('id', 64)->primary();
                $table->char('context', 64);
                $table->unsignedInteger('received')->default(0);
                $table->char('last_digest', 64)->nullable();
                $table->string('media_id', 36)->nullable();
                $table->unsignedBigInteger('expires_at')->index();
            });
        }
    }

    private function createMediaFileTable(): void
    {
        $tableName = $this->fileTableName;

        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create(
            $tableName,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('미디어 파일 고유 ID');

                $blueprint->string('file_id', 36)
                    ->comment('연결된 시스템 파일 ID');

                $blueprint->string('origin_file_id', 36)
                    ->nullable()
                    ->comment('원본 파일 ID (리사이즈 또는 파생 파일의 경우)');

                $blueprint->string('folder_id', 36)
                    ->comment('미디어 라이브러리 폴더 ID');

                $blueprint->string('user_id', 36)
                    ->nullable()
                    ->comment('업로드한 사용자 ID');

                $blueprint->string('title')
                    ->nullable()
                    ->comment('파일 제목');

                $blueprint->string('ext')
                    ->nullable()
                    ->comment('파일 확장자');

                $blueprint->string('caption')
                    ->nullable()
                    ->comment('파일 캡션');

                $blueprint->string('alt_text')
                    ->nullable()
                    ->comment('대체 텍스트');

                $blueprint->text('description')
                    ->nullable()
                    ->comment('파일 설명');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('멀티사이트 지원을 위한 사이트 키');

                $blueprint->timestamps();

                $blueprint->primary('id');
                $blueprint->index('site_key');
                $blueprint->index('folder_id');
            },
        );
    }

    private function migrateFileTable(): void
    {
        if (! $this->tableExists($this->fileTableName)) {
            $this->createMediaFileTable();
        }

        Schema::table(
            $this->fileTableName,
            function (Blueprint $blueprint): void {
                $columns = Schema::getColumns($this->fileTableName);

                if (! $this->hasColumn($columns, 'site_key')) {
                    $blueprint->string('site_key', 50)
                        ->nullable()
                        ->default('default')
                        ->comment('멀티사이트 지원을 위한 사이트 키');

                    $blueprint->index('site_key');
                }

                if (! $this->hasColumn($columns, 'origin_file_id')) {
                    $blueprint->string('origin_file_id', 36)
                        ->nullable()
                        ->comment('원본 파일 ID (리사이즈 또는 파생 파일의 경우)')
                        ->after('file_id');

                }
            },
        );
    }

    private function createMediaFolderTable(): void
    {
        $tableName = $this->folderTableName;

        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create(
            $tableName,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->primary()
                    ->comment('폴더 고유 ID');

                $blueprint->string('parent_id', 36)
                    ->nullable()
                    ->comment('상위 폴더 ID');

                $blueprint->string('disk')
                    ->comment('저장소 구분 이름');

                $blueprint->string('name')
                    ->comment('폴더 이름');

                $blueprint->integer('ordering')
                    ->comment('정렬 순서');

                $blueprint->string('site_key', 50)
                    ->nullable()
                    ->default('default')
                    ->comment('멀티사이트 지원을 위한 사이트 키');

                $blueprint->timestamps();

                $blueprint->index('site_key');
            },
        );
    }

    private function migrateFolderTable(): void
    {
        if (! $this->tableExists($this->folderTableName)) {
            $this->createMediaFolderTable();
        }

        Schema::table(
            $this->folderTableName,
            function (Blueprint $blueprint): void {
                $columns = Schema::getColumns($this->folderTableName);

                if (! $this->isColumnNullable($this->folderTableName, 'parent_id')) {
                    $blueprint->string('parent_id', 36)
                        ->nullable()
                        ->comment('상위 폴더 ID')
                        ->change();
                }

                if (! $this->hasColumn($columns, 'site_key')) {
                    $blueprint->string('site_key', 50)
                        ->nullable()
                        ->default('default')
                        ->comment('멀티사이트 지원을 위한 사이트 키');

                    $blueprint->index('site_key');
                }
            },
        );
    }

    private function createMediaClosureTable(): void
    {
        $tableName = $this->closureTableName;

        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create(
            $tableName,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('고유 ID');

                $blueprint->string('ancestor', 36)
                    ->comment('상위 폴더 ID (조상 폴더)');

                $blueprint->string('descendant', 36)
                    ->comment('하위 폴더 ID (자손 폴더)');

                $blueprint->integer('depth')
                    ->comment('계층 깊이');

                $blueprint->index('ancestor');
                $blueprint->index('descendant');
            },
        );
    }

    private function migrateClosureTable(): void
    {
        if (! $this->tableExists($this->closureTableName)) {
            $this->createMediaClosureTable();
        }
    }

    private function isStoredConfig(?string $siteKey = null): bool
    {
        $siteKey ??= app()->bound('xe.site') ? XeSite::getCurrentSiteKey() : 'default';

        return DB::table('config')
            ->where('name', 'media_library')
            ->where('site_key', $siteKey)
            ->exists();
    }

    private function seedConfig(?string $siteKey = null): void
    {
        $siteKey ??= app()->bound('xe.site') ? XeSite::getCurrentSiteKey() : 'default';

        DB::table('config')->insertOrIgnore([
            'name' => 'media_library',
            'vars' => '{"container":{}, "file":{"dimensions":{"MAX":{"width":4000, "height":4000}}}}',
            'site_key' => $siteKey,
        ]);
    }

    private function isStoredRootFolder(): bool
    {
        $siteKey = app()->bound('xe.site') ? XeSite::getCurrentSiteKey() : 'default';

        return DB::table($this->folderTableName)
            ->where('name', '/')
            ->where('site_key', $siteKey)
            ->exists();
    }

    private function createRootFolder(): void
    {

        $mediaLibraryFolder = MediaLibraryFolder::query()->create([
            'parent_id' => null,
            'disk' => 'media',
            'name' => '/',
            'ordering' => 0,
        ]);

        $mediaLibraryFolder->ancestors()->attach(
            $mediaLibraryFolder->getKey(),
            [$mediaLibraryFolder->getDepthName() => 0],
        );
    }

    private function isEveryFileBound(): bool
    {
        return ! $this->hasUnboundFilesByRelation('file')
            && ! $this->hasUnboundFilesByRelation('originFile');
    }

    private function hasUnboundFilesByRelation(string $relation): bool
    {
        return MediaLibraryFile::query()->whereHas($relation, static function ($query): void {
            $query->where('use_count', 0);
        })->exists();
    }

    private function bindFilesToMediaLibrary(): void
    {

        $fileUpdateMediaLibraryFiles = MediaLibraryFile::query()->whereHas(
            relation: 'file',
            callback: static function ($query): void {
                $query->where('use_count', 0);
            },
        )->get();

        foreach ($fileUpdateMediaLibraryFiles as $mediaLibraryFile) {
            $file = $mediaLibraryFile->file;

            if ($file instanceof File) {
                $this->bindFileToMediaLibrary($mediaLibraryFile->id, $file);
            }
        }

        $originFileUpdateMediaLibraryFiles = MediaLibraryFile::query()->whereHas(
            relation: 'originFile',
            callback: static function ($query): void {
                $query->where('use_count', 0);
            },
        )->get();

        foreach ($originFileUpdateMediaLibraryFiles as $originFileUpdateMediumLibraryFile) {
            $originFile = $originFileUpdateMediumLibraryFile->originFile;

            if ($originFile instanceof File) {
                $this->bindFileToMediaLibrary($originFileUpdateMediumLibraryFile->id, $originFile);
            }
        }
    }

    private function bindFileToMediaLibrary(string $mediaLibraryId, File $file): void
    {
        $connection = $file->getConnection();
        $connection->transaction(function () use ($connection, $mediaLibraryId, $file): void {
            $storedFile = $connection->table($file->getTable())->where(
                $file->getKeyName(),
                $file->getKey(),
            );
            $useCount = (int) $storedFile->lockForUpdate()->value('use_count');

            $attachments = app(FileAttachmentAction::class);

            if (! $attachments->isAttached($mediaLibraryId, $file)) {
                $attachments->attach($mediaLibraryId, $file);
            } elseif ($useCount === 0) {
                $storedFile->where('use_count', 0)->update([
                    'use_count' => $connection->table($file->getFileableTable())
                        ->where('file_id', $file->getKey())->count(),
                ]);
            }
        });
    }

    private function tablesExist(): bool
    {
        return $this->tableExists($this->fileTableName)
            && $this->tableExists($this->folderTableName)
            && $this->tableExists($this->closureTableName);
    }

    private function tableExists(string $tableName): bool
    {
        return Schema::hasTable($tableName);
    }

    private function hasColumn(array $columns, string $columnName): bool
    {
        foreach ($columns as $column) {
            if ($column['name'] === $columnName) {
                return true;
            }
        }

        return false;
    }

    private function isColumnNullable(string $tableName, string $columnName): bool
    {
        $columns = Schema::getColumns($tableName);

        foreach ($columns as $column) {
            if ($column['name'] === $columnName) {
                return $column['nullable'];
            }
        }

        return false;
    }

    private function hasOriginFileIdColumn(): bool
    {
        return Schema::hasColumn($this->fileTableName, 'origin_file_id');
    }
}
