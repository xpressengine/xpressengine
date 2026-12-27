<?php

namespace Xpressengine\Plugin\Dependencies;

use Composer\Semver\Semver;
use UnexpectedValueException;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;

final class PluginDependencyGuard
{
    public function __construct(private readonly PluginDependencyGraph $graph)
    {
    }

    public function assertCanActivate(string $id): void
    {
        $missingPlugins = [];
        $inactiveIds = [];
        $requiredUpdates = [];

        foreach ($this->constraintsByDependency($id) as $dependencyId => $constraints) {
            $dependency = $this->graph->plugin($dependencyId);

            if ($dependency === null) {
                $missingPlugins[] = $dependencyId.' ('.implode(', ', $constraints).')';

                continue;
            }

            // A cycle can lead back to the plugin we are about to activate.
            if ((string) $dependencyId !== $id && ! $dependency->isActivated()) {
                $inactiveIds[] = $dependencyId;
            }

            $version = $dependency->getVersion() ?? $dependency->getInstalledVersion();
            $incompatibleConstraints = [];

            foreach ($constraints as $constraint) {
                if (! $this->satisfies($version, $constraint)) {
                    $incompatibleConstraints[] = $constraint;
                }
            }

            if ($incompatibleConstraints !== []) {
                $requiredVersions = implode(', ', $incompatibleConstraints);
                $requiredUpdates[] = $dependencyId.' ('.($version ?? '?').' → '.$requiredVersions.')';
            }
        }

        if ($missingPlugins !== [] || $inactiveIds !== [] || $requiredUpdates !== []) {
            throw PluginDependencyException::activationBlocked(
                id: $id,
                missing: $missingPlugins,
                inactive: $inactiveIds,
                updates: $requiredUpdates,
            );
        }
    }

    /**
     * @param list<string> $selectedIds
     */
    public function assertCanDeactivate(string $id, array $selectedIds = []): void
    {
        $blockers = $this->activeDependents($id, $selectedIds);

        if ($blockers !== []) {
            throw PluginDependencyException::deactivationBlocked($id, $blockers);
        }
    }

    public function assertCanUninstall(string $id): void
    {
        $blockers = $this->activeDependents($id, []);

        if ($blockers !== []) {
            throw PluginDependencyException::uninstallBlocked($id, $blockers);
        }
    }

    /**
     * A shared dependency may have different constraints along different paths.
     */
    private function constraintsByDependency(string $pluginId): array
    {
        $constraints = [];
        $reachablePlugins = $this->graph->paths($pluginId);
        $reachablePlugins[$pluginId] = [];

        foreach ($reachablePlugins as $parentId => $_) {
            foreach ($this->graph->requirements($parentId) as $dependencyId => $constraint) {
                $constraints[$dependencyId][$constraint] = $constraint;
            }
        }

        return $constraints;
    }

    private function satisfies(?string $version, string $constraint): bool
    {
        if ($constraint === '*') {
            return true;
        }

        try {
            return $version !== null && Semver::satisfies($version, $constraint);
        } catch (UnexpectedValueException) {
            // Invalid package metadata cannot establish compatibility.
            return false;
        }
    }

    private function activeDependents(string $id, array $selectedIds): array
    {
        $selected = array_fill_keys($selectedIds, true);
        $blockers = [];

        foreach ($this->graph->paths($id, reverse: true) as $dependentId => $_) {
            if (! isset($selected[$dependentId]) && $this->graph->plugin($dependentId)->isActivated()) {
                $blockers[] = $dependentId;
            }
        }

        return $blockers;
    }
}
