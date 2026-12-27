<?php

/**
 * Class DocumentMigration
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
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Document\Models\Document;
use Xpressengine\Support\Migration;

/**
 * Class DocumentMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class DocumentMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'document_instance_index' => ['instance_id', 'status', 'display', 'published'],
    ];

    private const string DOCUMENT_TABLE = 'documents';

    private const string REVISION_TABLE = 'documents_revision';

    private const array CONFIG_VARS = [
        'instanceId' => 0,
        'instanceName' => 0,
        'division' => false,
        'revision' => false,
        'comment' => true,
        'assent' => true,
        'nonmember' => false,
        'reply' => false,
    ];

    public function install(): void
    {
        $this->createDocuments();
        $this->createRevisions();
    }

    public function installed(string $siteKey = 'default'): void
    {
        $this->storeDocumentConfig($siteKey);

    }

    public function checkUpdated($installedVersion = null): bool
    {
        return Schema::hasColumn(self::DOCUMENT_TABLE, 'site_key')
            && Schema::hasColumn(self::REVISION_TABLE, 'site_key')
            && $this->missingLookupIndexes(self::DOCUMENT_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update($installedVersion = null): void
    {
        $this->ensureSiteKeyColumn(self::DOCUMENT_TABLE);
        $this->ensureSiteKeyColumn(self::REVISION_TABLE);
        $this->ensureLookupIndexes(self::DOCUMENT_TABLE, self::LOOKUP_INDEXES);
    }

    public function createDivision(Builder $builder, string $table): void
    {
        if ($builder->hasTable($table)) {
            return;
        }

        $builder->create(
            $table,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36);
                $blueprint = $this->addDocumentColumns($blueprint);

                $blueprint->index('site_key');
                $blueprint->index('created_at');
                $blueprint->unique([
                    'head',
                    'reply',
                ]);
                $blueprint->primary(['id']);
            }
        );
    }

    private function createDocuments(string $table = self::DOCUMENT_TABLE): void
    {
        if (Schema::hasTable($table)) {
            $this->ensureLookupIndexes($table, self::LOOKUP_INDEXES);

            return;
        }

        Schema::create(
            $table,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('document ID');

                $blueprint = $this->addDocumentColumns($blueprint);

                self::addLookupIndexes($blueprint, self::LOOKUP_INDEXES);
                $blueprint->index('site_key');
                $blueprint->index('created_at');
                $blueprint->unique([
                    'head',
                    'reply',
                ]);
                $blueprint->primary(['id']);
            }
        );
    }

    private function createRevisions(string $table = self::REVISION_TABLE): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create(
            $table,
            function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('document ID');

                $blueprint = $this->addDocumentColumns($blueprint);

                $blueprint->string('revision_id', 36)
                    ->comment('revision ID');

                $blueprint->integer('revision_no')
                    ->default(0)
                    ->comment('revision version number. It starts with 0 and increases when added.');

                $blueprint->index('site_key');
                $blueprint->index('created_at');
                $blueprint->primary(['revision_id']);
                $blueprint->index([
                    'id',
                    'revision_no',
                ]);
            }
        );
    }

    private function storeDocumentConfig(string $siteKey): void
    {
        DB::table('config')->insertOrIgnore([
            'name' => 'document',
            'vars' => json_encode(self::CONFIG_VARS, flags: JSON_THROW_ON_ERROR),
            'site_key' => $siteKey,
        ]);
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

    private function addDocumentColumns(Blueprint $blueprint): Blueprint
    {
        $blueprint->string('parent_id', 36)
            ->default('')
            ->comment('parent document ID');

        $blueprint->string('instance_id', 36)
            ->default('')
            ->comment('instance ID. This is associated with area classification as like Menu, Board.');

        $blueprint->string('type', 36)
            ->default('')
            ->comment('Module Type. Module ID of registered this document.');

        $blueprint->string('user_type', 16)
            ->default('normal')
            ->comment('User Type. Type of document writer. user/guest/anonymity/normal');

        $blueprint->string('user_id', 36)
            ->comment('User ID. User ID of document writer. If userType is guest or anonymity it can be empty string.');

        $blueprint->string('writer', 200)
            ->comment('document writer name. It is usually a User displayName. It can be differ if userType is guest or anonymity.');

        $blueprint->string('email')
            ->nullable()
            ->comment('Email. It is usually Null. It registered if userType is guest.');

        $blueprint->string('certify_key', 200)
            ->comment('Certify key. It is usually empty string. It registered if userType is guest.');

        $blueprint->integer('read_count')
            ->default(0)
            ->comment('document read count');

        $blueprint->integer('comment_count')
            ->default(0)
            ->comment('commented registered counter');

        $blueprint->integer('assent_count')
            ->default(0)
            ->comment('assent count. The count for assent type.');

        $blueprint->integer('dissent_count')
            ->default(0)
            ->comment('dissent count. The count for dissent type.');

        $blueprint->integer('approved')
            ->default(Document::APPROVED_APPROVED)
            ->comment('approved status. 0:rejected/10:waiting/30:approved');

        $blueprint->integer('published')
            ->default(Document::PUBLISHED_PUBLISHED)
            ->comment('published status. 0:rejected/10:waiting/20:reserved/30:published');

        $blueprint->integer('status')
            ->default(Document::STATUS_PUBLIC)
            ->comment('document status. 0:trash/10:temporary/20:private/30:public/50:notice');

        $blueprint->integer('display')
            ->default(Document::DISPLAY_VISIBLE)
            ->comment('display status. 0:hidden/10:secret/20:visible');

        $blueprint->integer('format')
            ->default(Document::FORMAT_HTML)
            ->comment('document content format. 0:none/10:HTML');

        $blueprint->string('locale', 4)
            ->default('')
            ->comment('locale information. Empty string if not set. ko:korean/en:english/...');

        $blueprint->string('title', 180)
            ->comment('document title');

        $blueprint->longText('content')
            ->comment('document content');

        $blueprint->text('pure_content')
            ->comment('document pure content. There is content for human readable(HTML removed). It using for fulltext search.');

        $blueprint->timestamp('created_at')
            ->nullable()
            ->comment('document created date');

        $blueprint->timestamp('updated_at')
            ->nullable()
            ->comment('document updated date');

        $blueprint->timestamp('published_at')
            ->nullable()
            ->comment('document published date');

        $blueprint->timestamp('deleted_at')
            ->nullable()
            ->comment('document deleted date. for soft delete.');

        $blueprint->string('head', 50)
            ->comment('document order. It using for document list sorting. Enables sorting of parent-child relationship documents.');

        $blueprint->string('reply', 150)
            ->comment('string for sorting parent-child documents');

        $blueprint->string('ipaddress', 16)
            ->comment('IP address of document writer');

        $blueprint->string('site_key', 50)
            ->nullable()
            ->default('default')
            ->comment('site key. for multi web site support.');

        return $blueprint;
    }

    public function create($table, $revision = ''): void
    {
        $this->createDocuments($table);

        if ($revision !== '') {
            $this->createRevisions($revision);
        }
    }
}
