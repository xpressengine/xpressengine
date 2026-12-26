@php
    use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;

    // Store search and detail responses may expose Composer data on the item or its latest release.
    $rawRequirements = data_get($storePluginItem, 'latest_release.composer.require')
        ?? data_get($storePluginItem, 'latest_release.require')
        ?? data_get($storePluginItem, 'composer.require')
        ?? data_get($storePluginItem, 'require')
        ?? data_get($storePluginItem, 'latest_release.dependencies')
        ?? data_get($storePluginItem, 'dependencies');

    $requirements = is_array($rawRequirements) || $rawRequirements instanceof stdClass
        ? PluginDependencyGraph::requirementsFrom((array) $rawRequirements)
        : [];
@endphp

@if ($requirements)
    <div class="xe-plugin-relations">
        <strong class="xe-plugin-relations__label">{{ xe_trans('xe::pluginRequires') }}</strong>
        <div class="xe-plugin-relations__items">
            @foreach ($requirements as $id => $constraint)
                <span class="xe-plugin-relations__item">{{ $id }} ({{ $constraint }})</span>
            @endforeach
        </div>
    </div>
@else
    <p class="xe-plugin-relations__unknown">
        {{ xe_trans('xe::storePluginRequirementsUnknown') }}
    </p>
@endif
