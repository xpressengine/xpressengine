<?php

/**
 * Class PluginListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use JsonException;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;

/**
 * Class PluginListCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:list {--json : Display the result as JSON}')]
#[Description('List installed XpressEngine plugins')]
final class PluginListCommand extends Command
{
    public function __construct(
        private readonly PluginHandler $pluginHandler,
    ) {
        parent::__construct();
    }

    /**
     * @throws JsonException
     */
    public function handle(): int
    {
        $rows = $this->rows();

        if ($this->shouldOutputJson()) {
            $this->line(json_encode($rows, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        if ($rows === []) {
            $this->components->warn(
                "Your application doesn't have any plugins.",
            );

            return self::SUCCESS;
        }

        $this->table([
            'ID',
            'Status',
            'Title',
            'Version',
            'Class',
        ], $rows);

        return self::SUCCESS;
    }

    private function rows(): array
    {
        $rows = array_map(
            $this->pluginRow(...),
            $this->pluginHandler->getPlugins()->getList(),
        );

        usort(
            $rows,
            static fn (array $left, array $right): int => $left['id'] <=> $right['id'],
        );

        return $rows;
    }

    private function pluginRow(PluginEntity $plugin): array
    {
        return [
            'id' => (string) $plugin->getId(),
            'status' => (string) $plugin->getStatus(),
            'title' => (string) ($plugin->getTitle() ?? ''),
            'version' => (string) ($plugin->getVersion() ?? ''),
            'class' => (string) $plugin->getClass(),
        ];
    }

    private function shouldOutputJson(): bool
    {
        return $this->option('json') === true;
    }
}
