<?php

/**
 * Class TypedComponentListCommand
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

use Illuminate\Console\Command;

/**
 * Class TypedComponentListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Component
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class TypedComponentListCommand extends Command
{
    protected string $componentType;

    public function __construct(
        private readonly ComponentRegistryReader $componentReader,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! $this->componentReader->supportsType($this->componentType)) {
            $this->components->error("Unsupported component type [{$this->componentType}].");

            return self::FAILURE;
        }

        $componentRows = $this->componentReader->all($this->componentType);

        if ($this->shouldOutputJson()) {
            $this->line(
                json_encode($componentRows, JSON_THROW_ON_ERROR),
            );

            return self::SUCCESS;
        }

        if ($componentRows === []) {
            $this->components->warn(
                sprintf('No [%s] components found.', $this->componentType),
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

    private function shouldOutputJson(): bool
    {
        return $this->option('json') === true;
    }
}
