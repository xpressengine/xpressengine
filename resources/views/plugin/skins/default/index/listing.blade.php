@php
    use App\Facades\XePlugin;
    use Illuminate\Support\Arr;
    use Xpressengine\Plugin\PluginEntity;

    /**
     * @var iterable<PluginEntity> $plugins
     * @var PluginEntity $plugin
     * @var array<string, string> $componentTypes
     * @var string $installType
     */
    $filters = array_filter(request()->query(), 'is_string');
    $filters['install_type'] = $installType;
    $keyword = $filters['query'] ?? '';
    $component = $filters['component'] ?? '';
    $status = $filters['status'] ?? '';

    $statusLabels = [
        XePlugin::STATUS_ACTIVATED => xe_trans('xe::activatedPlugin'),
        XePlugin::STATUS_DEACTIVATED => xe_trans('xe::deactivatedPlugin'),
    ];
    $statusLabel = $statusLabels[$status] ?? (xe_trans('xe::order') . ' ' . xe_trans('xe::filter'));
    $componentLabel = $componentTypes[$component] ?? xe_trans('xe::supportingComponents');
    $searchLabel = xe_trans('xe::search');
    $hasFilters = $keyword !== '' || $status !== '' || $component !== '';

    $bulkActions = [
        ['settings.plugins.manage.activate', '__xe_activate_plugin', 'xe::activate'],
        ['settings.plugins.manage.deactivate', '__xe_deactivate_plugin', 'xe::deactivate'],
        ['settings.plugins.manage.delete', '__xe_remove_plugin', 'xe::delete'],
    ];
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::pluginInstalled') }}
    </h2>
@endsection

@section('page_description')
    <small>
        {{ xe_trans('xe::pluginListDescription') }}
    </small>
@endsection

@include($_skin::view('index.tab'))

<div class="row">
    <div class="col-sm-12">
        <div id="accordion" @class(['panel-group', 'plugin-list-fetched' => $installType === 'fetched'])>
            <div class="panel">
                <div class="panel-heading" style="padding-top: 17px; padding-bottom: 17px;">
                    <div class="pull-right">
                        @if ($installType === 'fetched')
                            <div class="search-btn-group">
                                <a
                                        href="{{ route('settings.plugins.install.index') }}"
                                        class="xe-btn xe-btn-install"
                                >
                                    <i class="xi-plus" aria-hidden="true"></i>
                                    {{ xe_trans('xe::installNewPlugin') }}
                                </a>
                            </div>
                        @endif

                        <div class="input-group search-group">
                            <form
                                    action="{{ route('settings.plugins') }}"
                                    method="get"
                                    role="search"
                                    aria-label="{{ $searchLabel }}"
                            >
                                <div class="search-group-filter">
                                    <button
                                            type="button"
                                            class="btn btn-default dropdown-toggle"
                                            data-toggle="dropdown"
                                            aria-expanded="false"
                                    >
                                        <span class="text">
                                            {{ $statusLabel }}
                                        </span>
                                        <span class="caret" aria-hidden="true"></span>
                                    </button>

                                    <ul class="dropdown-menu">
                                        <li>
                                            <a href="{{ route('settings.plugins', Arr::except($filters, 'status')) }}">
                                                {{ xe_trans('xe::all') }}
                                            </a>
                                        </li>

                                        @foreach ($statusLabels as $key => $label)
                                            <li @class(['active' => $status === $key])>
                                                <a href="{{ route('settings.plugins', ['status' => $key] + $filters) }}">
                                                    {{ $label }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="input-group-btn">
                                    <button
                                            type="button"
                                            class="btn btn-default dropdown-toggle"
                                            data-toggle="dropdown"
                                            aria-expanded="false"
                                    >
                                        {{ $componentLabel }}
                                        <span class="caret" aria-hidden="true"></span>
                                    </button>

                                    <ul class="dropdown-menu">
                                        <li>
                                            <a href="{{ route('settings.plugins', Arr::except($filters, 'component')) }}">
                                                {{ xe_trans('xe::all') }} {{ xe_trans('xe::component') }}
                                            </a>
                                        </li>

                                        @foreach ($componentTypes as $type => $typeText)
                                            <li @class(['active' => $component === $type])>
                                                <a href="{{ route('settings.plugins', ['component' => $type] + $filters) }}">
                                                    {{ $typeText }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="search-input-group">
                                    @foreach (Arr::except($filters, 'query') as $name => $value)
                                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                    @endforeach

                                    <input
                                            type="text"
                                            class="form-control"
                                            name="query"
                                            value="{{ $keyword }}"
                                            placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                            aria-label="{{ $searchLabel }}"
                                    >

                                    <button type="submit" class="btn-link" aria-label="{{ $searchLabel }}">
                                        <i class="xi-search" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="pull-left">
                        <div class="btn-group">
                            <button type="button" class="btn btn-default __xe_check_all">
                                {{ xe_trans('xe::selectAll') }}
                            </button>
                        </div>

                        <div class="btn-group __xe_control_btn">
                            @foreach ($bulkActions as [$actionRoute, $actionClass, $actionLabel])
                                <a
                                        href="{{ route($actionRoute) }}"
                                        class="btn btn-default on {{ $actionClass }}"
                                >
                                    <span>{{ xe_trans($actionLabel) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <ul class="list-group list-plugin">
                    @forelse ($plugins as $plugin)
                        @include($_skin::view('index.item'))
                    @empty
                        <li class="list-group-item text-center">
                            {{ xe_trans($hasFilters ? 'xe::noSearchResults' : 'xe::noPlugins') }}
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
