<?php

/**
 * Class ComponentListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Component
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Component;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Class ComponentListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Component
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('component:list
    {type? : Filter by component type. Examples: skin, widget, fieldType, editortool}
    {--json : Display the result as JSON}')]
#[Description('List registered XpressEngine components')]
final class ComponentListCommand extends Command
{
    public function __construct(
        private readonly ComponentRegistryReader $componentReader,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $componentRows = $this->componentReader->all(
            $this->resolveComponentTypeFilter(),
        );

        if ($this->shouldOutputJson()) {
            $this->line(
                json_encode($componentRows, JSON_THROW_ON_ERROR),
            );

            return self::SUCCESS;
        }

        if ($componentRows === []) {
            $this->components->warn(
                'No components found.',
            );

            return self::SUCCESS;
        }

        $this->table(
            [
                'Type',
                'Plugin',
                'ID',
                'Name',
                'Description',
                'Class',
            ],
            $componentRows,
        );

        return self::SUCCESS;
    }

    private function resolveComponentTypeFilter(): ?string
    {
        $type = $this->argument('type');

        return is_string($type) && $type !== '' ? $type : null;
    }

    private function shouldOutputJson(): bool
    {
        return $this->option('json') === true;
    }
}
