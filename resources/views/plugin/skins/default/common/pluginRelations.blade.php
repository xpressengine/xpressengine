@php
    use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;

    /** @var PluginDependencyGraph $dependencyGraph */
    $relations = [
        'xe::pluginRequires' => $dependencyGraph->requirements($pluginId),
        'xe::pluginRequiredBy' => $dependencyGraph->dependents($pluginId),
    ];
@endphp

@foreach ($relations as $label => $related)
    @if ($related)
        <div class="xe-plugin-relations">
            <strong class="xe-plugin-relations__label">{{ xe_trans($label) }}</strong>
            <div class="xe-plugin-relations__items">
                @foreach ($related as $relatedId => $relation)
                    @php
                        $relatedPlugin = $dependencyGraph->plugin($relatedId);
                    @endphp
                    <span class="xe-plugin-relations__item">
                        @if ($relatedPlugin)
                            <a href="{{ route('settings.plugins.show', ['pluginId' => $relatedId]) }}">
                                {{ $relatedPlugin->getTitle() }}
                            </a>
                        @else
                            {{ $relatedId }}
                        @endif
                        @include('plugin.skins.default.common.pluginRelationStatus')
                    </span>
                @endforeach
            </div>
        </div>
    @endif
@endforeach
