<?php

namespace Xpressengine\Plugin\Dependencies;

use SplQueue;
use Xpressengine\Plugin\PluginEntity;

/** Snapshot of package requirements. Activation status stays on the live entities. */
final class PluginDependencyGraph
{
    /** @var array<string, PluginEntity> */
    private array $plugins = [];

    /** @var array<string, array<string, string>> */
    private array $requires = [];

    /** @var array<string, array<string, PluginEntity>> */
    private array $requiredBy = [];

    /**
     * @param iterable<PluginEntity> $plugins
     */
    public function __construct(iterable $plugins)
    {
        $pluginIdsByPackage = [];

        foreach ($plugins as $plugin) {
            $pluginId = $plugin->getId();
            $packageName = $plugin->getName();

            $this->plugins[$pluginId] = $plugin;

            if ($packageName) {
                $pluginIdsByPackage[$packageName] = $pluginId;
            }
        }

        foreach ($this->plugins as $pluginId => $plugin) {
            $requirements = $plugin->getMetaData('require') ?? [];

            foreach ($requirements as $packageName => $constraint) {
                // Private plugins may use another vendor. Never resolve them by suffix alone.
                $dependencyId = $pluginIdsByPackage[$packageName] ?? self::pluginId($packageName);

                if ($dependencyId === null || ! is_string($constraint)) {
                    continue;
                }

                // An unrelated package occupies this ID. Keep the missing requirement distinct.
                if (! isset($pluginIdsByPackage[$packageName]) && isset($this->plugins[$dependencyId])) {
                    $dependencyId = $packageName;
                }

                $this->requires[$pluginId][$dependencyId] = $constraint;
                $this->requiredBy[$dependencyId][$pluginId] = $plugin;
            }
        }
    }

    /**
     * @return array<string, string> Plugin ID => Composer version constraint, including missing plugins.
     */
    public static function requirementsFrom(array $require): array
    {
        $requirements = [];

        foreach ($require as $packageName => $constraint) {
            $pluginId = self::pluginId($packageName);

            if ($pluginId !== null && is_string($constraint)) {
                $requirements[$pluginId] = $constraint;
            }
        }

        return $requirements;
    }

    public function plugin(string $id): ?PluginEntity
    {
        return $this->plugins[$id] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function requirements(string $id): array
    {
        return $this->requires[$id] ?? [];
    }

    /**
     * @return array<string, PluginEntity>
     */
    public function dependents(string $id): array
    {
        return $this->requiredBy[$id] ?? [];
    }

    /**
     * @return array<string, list<string>> One shortest path per plugin, excluding the start itself.
     */
    public function paths(string $id, bool $reverse = false): array
    {
        $edges = $reverse ? $this->requiredBy : $this->requires;
        $paths = [$id => [$id]];
        $queue = new SplQueue;
        $queue->enqueue($id);

        while (! $queue->isEmpty()) {
            $currentId = $queue->dequeue();

            foreach ($edges[$currentId] ?? [] as $nextId => $_) {
                if (isset($paths[$nextId])) {
                    continue;
                }

                $paths[$nextId] = [...$paths[$currentId], (string) $nextId];
                $queue->enqueue($nextId);
            }
        }

        unset($paths[$id]);

        return $paths;
    }

    private static function pluginId(string $package): ?string
    {
        $pattern = '~^xpressengine-plugin/([a-z0-9][a-z0-9_.-]*)$~D';

        return preg_match($pattern, $package, $match) ? $match[1] : null;
    }
}
