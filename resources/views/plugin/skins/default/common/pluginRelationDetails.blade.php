@php
    use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;

    /** @var PluginDependencyGraph $dependencyGraph */
    $relationDirections = [
        'xe::pluginRequires' => false,
        'xe::pluginRequiredBy' => true,
    ];
@endphp

@foreach ($relationDirections as $label => $reverse)
    @if ($paths = $dependencyGraph->paths($pluginId, $reverse))
        <section class="xe-plugin-paths">
            <strong class="xe-plugin-paths__heading">
                {{ xe_trans($label) }} <span>({{ count($paths) }})</span>
            </strong>
            @foreach ($paths as $relatedId => $path)
                @php
                    $relatedPlugin = $dependencyGraph->plugin($relatedId);
                    $pathLength = count($path);
                    $neighborId = $path[$pathLength - 2];

                    $dependentId = $reverse ? $relatedId : $neighborId;
                    $requiredId = $reverse ? $neighborId : $relatedId;
                    $constraint = $dependencyGraph->requirements($dependentId)[$requiredId];

                    $dependencyKind = $pathLength === 2
                        ? 'xe::pluginDirectDependency'
                        : 'xe::pluginIndirectDependency';
                @endphp
                <div class="xe-plugin-paths__row">
                    <div class="xe-plugin-paths__path">
                        <span class="xe-plugin-paths__kind">
                            {{ xe_trans($dependencyKind) }}
                        </span>
                        @foreach ($reverse ? array_reverse($path) : $path as $id)
                            @unless ($loop->first)
                                <span class="xe-plugin-paths__arrow">→</span>
                            @endunless
                            @if ($id === $pluginId)
                                <span>{{ $dependencyGraph->plugin($id)->getTitle() }}</span>
                            @elseif ($node = $dependencyGraph->plugin($id))
                                <a href="{{ route('settings.plugins.show', ['pluginId' => $id]) }}">{{ $node->getTitle() }}</a>
                            @else
                                <span>{{ $id }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="xe-plugin-paths__meta">
                        <span>{{ xe_trans('xe::pluginVersionConstraint', [
                            'name' => $dependencyGraph->plugin($requiredId)?->getTitle() ?? $requiredId,
                            'version' => $constraint,
                        ]) }}</span>
                        <span class="xe-plugin-paths__installed">
                            {{ $relatedPlugin?->getTitle() ?? $relatedId }}
                            @if ($relatedPlugin)
                                {{ xe_trans('xe::installed') }} {{ $relatedPlugin->getVersion() }}
                            @endif
                            @include('plugin.skins.default.common.pluginRelationStatus')
                        </span>
                    </div>
                </div>
            @endforeach
        </section>
    @endif
@endforeach
