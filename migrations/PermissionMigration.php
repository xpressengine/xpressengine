<?php

/**
 * Class PermissionMigration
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
 * Class PermissionMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionMigration extends Migration
{
    private const string SITE_KEY_COLUMN = 'site_key';

    public function install(): void
    {
        $this->createPermissions();

    }

    private function createPermissions(): void
    {
        if (Schema::hasTable('permissions')) {
            return;
        }

        Schema::create(
            table: 'permissions',
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string(self::SITE_KEY_COLUMN, 50)
                    ->default('default')
                    ->comment('site key. for multi web site support.');

                $blueprint->string('name')
                    ->comment('permission name');

                $blueprint->text('grants')
                    ->comment('grant information. JSON data type.');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('created date');

                $blueprint->timestamp('updated_at')
                    ->nullable()
                    ->comment('updated date');

                $blueprint->unique([
                    self::SITE_KEY_COLUMN,
                    'name',
                ]);
            },
        );
    }
}
