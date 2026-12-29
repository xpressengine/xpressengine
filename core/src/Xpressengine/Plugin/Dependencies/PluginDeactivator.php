<?php

namespace Xpressengine\Plugin\Dependencies;

use Throwable;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;
use Xpressengine\Plugin\PluginHandler;

final readonly class PluginDeactivator
{
    public function __construct(private PluginHandler $handler)
    {
    }

    /**
     * @param list<string> $ids
     */
    public function preflight(array $ids): PluginDeactivationResult
    {
        $graph = new PluginDependencyGraph($this->handler->getPlugins());
        $activeIds = [];
        $skippedIds = [];
        $missingIds = [];

        foreach (array_unique($ids) as $pluginId) {
            $plugin = $graph->plugin($pluginId);

            if ($plugin === null) {
                $missingIds[] = $pluginId;
            } elseif ($plugin->isActivated()) {
                $activeIds[] = $pluginId;
            } else {
                $skippedIds[] = $pluginId;
            }
        }

        if ($missingIds !== []) {
            $message = PluginDependencyMessage::translate(
                'pluginDeactivationMissing',
                'Plugin not found',
            );

            return new PluginDeactivationResult(
                pending: $activeIds,
                skipped: $skippedIds,
                error: $message.': '.implode(', ', $missingIds),
            );
        }

        sort($activeIds, SORT_STRING);

        $guard = new PluginDependencyGuard($graph);
        $blockingMessages = [];

        foreach ($activeIds as $pluginId) {
            try {
                $guard->assertCanDeactivate($pluginId, $activeIds);
            } catch (PluginDependencyException $exception) {
                $blockingMessages[] = $exception->getMessage();
            }
        }

        if ($blockingMessages !== []) {
            return new PluginDeactivationResult(
                pending: $activeIds,
                skipped: $skippedIds,
                error: implode("\n", $blockingMessages),
            );
        }

        $orderedIds = $this->deactivationOrder($graph, $activeIds);

        if (count($orderedIds) !== count($activeIds)) {
            $unresolvedIds = array_diff($activeIds, $orderedIds);
            $message = PluginDependencyMessage::translate(
                'pluginDeactivationCycle',
                'Cannot determine deactivation order due to a dependency cycle',
            );

            return new PluginDeactivationResult(
                pending: $activeIds,
                skipped: $skippedIds,
                error: $message.': '.implode(', ', $unresolvedIds),
            );
        }

        return new PluginDeactivationResult(
            pending: $orderedIds,
            skipped: $skippedIds,
        );
    }

    /**
     * @param list<string> $ids
     */
    public function deactivate(array $ids): PluginDeactivationResult
    {
        $plan = $this->preflight($ids);

        if (! $plan->succeeded() || $plan->pending === []) {
            return $plan;
        }

        foreach ($plan->pending as $index => $pluginId) {
            try {
                $this->handler->deactivatePlugin($pluginId);
            } catch (Throwable $exception) {
                $error = PluginDependencyMessage::translate(
                    'pluginDeactivationFailed',
                    'Deactivation failed',
                ).': '.$pluginId;

                if ($exception instanceof PluginDependencyException) {
                    $error .= ' '.$exception->getMessage();
                } else {
                    report($exception);
                }

                return new PluginDeactivationResult(
                    completed: array_slice($plan->pending, 0, $index),
                    failed: $pluginId,
                    pending: array_slice($plan->pending, $index + 1),
                    skipped: $plan->skipped,
                    error: $error,
                );
            }
        }

        return new PluginDeactivationResult(
            completed: $plan->pending,
            skipped: $plan->skipped,
        );
    }

    /**
     * @param list<string> $activeIds
     *
     * @return list<string> Plugins that can be ordered, dependents first.
     */
    private function deactivationOrder(PluginDependencyGraph $graph, array $activeIds): array
    {
        $remainingDependents = array_fill_keys($activeIds, 0);
        $dependenciesByPlugin = [];
        $orderedIds = [];

        foreach ($activeIds as $pluginId) {
            // An inactive intermediate plugin can still connect two active plugins.
            foreach ($graph->paths($pluginId, reverse: true) as $dependentId => $_) {
                if (isset($remainingDependents[$dependentId])) {
                    ++$remainingDependents[$pluginId];
                    $dependenciesByPlugin[$dependentId][] = $pluginId;
                }
            }

            // paths() excludes the starting node, so count a self-dependency separately.
            if (isset($graph->requirements($pluginId)[$pluginId])) {
                ++$remainingDependents[$pluginId];
            }

            if ($remainingDependents[$pluginId] === 0) {
                $orderedIds[] = $pluginId;
            }
        }

        for ($index = 0; $index < count($orderedIds); ++$index) {
            $pluginId = $orderedIds[$index];

            foreach ($dependenciesByPlugin[$pluginId] ?? [] as $dependencyId) {
                if (--$remainingDependents[$dependencyId] === 0) {
                    $orderedIds[] = $dependencyId;
                }
            }
        }

        return $orderedIds;
    }
}
