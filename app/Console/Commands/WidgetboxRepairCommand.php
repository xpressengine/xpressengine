<?php

/**
 * Class WidgetboxRepairCommand
 *
 * @category    Console
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Xpressengine\Migrations\WidgetboxMigration;

/**
 * Class WidgetboxRepairCommand
 *
 * @category    Console
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('widgetbox:repair')]
#[Description('Repair the widget schema and restore missing site widgets')]
class WidgetboxRepairCommand extends Command
{
    public function handle(WidgetboxMigration $migration): int
    {
        $sites = DB::table('site')->orderBy('site_key')->pluck('site_key');

        if ($sites->isEmpty()) {
            $this->error('No installed sites found.');

            return self::FAILURE;
        }

        // MariaDB의 DDL은 암묵적으로 커밋되므로 데이터 보정과 분리한다.
        if (! $migration->checkUpdated()) {
            if (! $this->repairSchema($migration)) {
                $this->error('Widget schema repair failed.');

                return self::FAILURE;
            }
        }

        foreach ($sites as $siteKey) {
            DB::transaction(fn () => $migration->init($siteKey));
            $this->info("Widget defaults ready: {$siteKey}");
        }

        return self::SUCCESS;
    }

    private function repairSchema(WidgetboxMigration $migration): bool
    {
        $migration->update();

        return $migration->checkUpdated();
    }
}
