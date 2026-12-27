<?php

/**
 * Class RoutingMigration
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
 * Class RoutingMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RoutingMigration extends Migration
{
    use Concerns\ManagesLookupIndexes;

    private const array LOOKUP_INDEXES = [
        'url_index' => ['url'],
    ];

    private const string ROUTING_TABLE = 'instance_route';

    private const string SITE_KEY_COLUMN = 'site_key';

    public function install(): void
    {
        $this->createRouting();

    }

    public function checkUpdated($installedVersion = null): bool
    {
        return $this->missingLookupIndexes(self::ROUTING_TABLE, self::LOOKUP_INDEXES) === [];
    }

    public function update($installedVersion = null): void
    {
        $this->ensureLookupIndexes(self::ROUTING_TABLE, self::LOOKUP_INDEXES);
    }

    private function createRouting(): void
    {
        if (Schema::hasTable(self::ROUTING_TABLE)) {
            $this->ensureLookupIndexes(self::ROUTING_TABLE, self::LOOKUP_INDEXES);

            return;
        }

        Schema::create(
            table: self::ROUTING_TABLE,
            callback: static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('url')
                    ->comment('URL');

                $blueprint->string('module')
                    ->comment('module ID');

                $blueprint->string('instance_id')
                    ->comment('instance ID. menu item ID');

                $blueprint->string('menu_id')
                    ->comment('menu ID. menu ID');

                $blueprint->string(self::SITE_KEY_COLUMN)
                    ->comment('site key. for multi web site support.');

                $blueprint->unique('instance_id');
                self::addLookupIndexes($blueprint, self::LOOKUP_INDEXES);
            },
        );
    }
}
