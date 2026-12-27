@php
    use Xpressengine\Plugin\PluginEntity;
    use Xpressengine\Plugin\PluginHandler;

    /**
     * @var array<string, PluginEntity> $extensions
     * @var PluginEntity $item
     * @var PluginHandler $handler
     * @var array<string, array<string, mixed>> $unresolvedComponents
     * @var array<string, string> $componentTypes
     * @var string $key
     * @var string $component
     */
    $selectedComponent = request()->query('component');
    $selectedComponent = is_string($selectedComponent) ? $selectedComponent : '';
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::installedExtension') }}
    </h2>
@stop

@section('page_description')
    <small>
        {{ xe_trans('xe::installedExtensionDescription') }}
    </small>
@endsection

<div class="row">
    <form
            method="get"
            action="{{ route('settings.extension.installed') }}"
            role="search"
            aria-label="{{ xe_trans('xe::installedExtension') }}"
    >
        <input
                type="hidden"
                name="status"
                value="{{ request()->query('status') }}"
        />

        <input
                type="hidden"
                name="component"
                value="{{ $selectedComponent }}"
        />

        <div class="col-sm-12">
            @include('plugin.skins.default.installedTabs')

            <div class="panel-group" style="margin-bottom: 0; border-bottom: 0">
                <div class="panel" style="border-bottom: 0">
                    <div class="panel-heading">
                        @include('plugin.skins.default.common.installedActions')

                        <div class="pull-right text-align--right">
                            <div class="search-btn-group">
                                <a
                                        href="{{ route('settings.plugins.manage.make.plugin') }}"
                                        class="xe-btn xe-btn-primary __xe_make_plugin"
                                >
                                    <i class="xi-puzzle"></i>
                                    {{ xe_trans('xe::plugin') }}
                                    {{ xe_trans('xe::create') }}
                                </a>

                                <a
                                        href="{{ route('settings.plugins.manage.make.theme') }}"
                                        class="xe-btn __xe_make_theme"
                                >
                                    <i class="xi-layout-snb-o"></i>
                                    {{ xe_trans('xe::theme') }}
                                    {{ xe_trans('xe::create') }}
                                </a>

                                <a
                                        href="{{ route('settings.plugins.manage.make.skin') }}"
                                        class="xe-btn __xe_make_skin"
                                >
                                    <i class="xi-paper-o"></i>

                                    {{ xe_trans('xe::skin') }}
                                    {{ xe_trans('xe::create') }}
                                </a>
                            </div>

                            <div class="input-group search-group">
                                <div class="input-group-btn">
                                    <button
                                            type="button"
                                            class="btn btn-default dropdown-toggle"
                                            data-toggle="dropdown"
                                            aria-expanded="false"
                                            aria-label="{{ xe_trans('xe::supportingComponents') }}"
                                    >
                                        <span class="selected-type">
                                            {{ $componentTypes[$selectedComponent] ?? xe_trans('xe::supportingComponents') }}
                                        </span>

                                        <span class="caret"></span>
                                    </button>

                                    <ul class="dropdown-menu __component_list" role="menu">
                                        <li>
                                            <a href="#" data-value="">
                                                {{ xe_trans('xe::all') }}
                                            </a>
                                        </li>

                                        @foreach ($componentTypes as $key => $component)
                                            <li @class(['active' => $selectedComponent === (string) $key])>
                                                <a href="#" data-value="{{ $key }}">
                                                    {{ $component }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                @include('plugin.skins.default.common.installedSearch')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="col-sm-12">
        <div class="panel-group">
            <div class="panel" style="border-top: 0">
                <ul class="list-group list-plugin">
                    @foreach ($extensions as $item)
                        @include($_skin::view('common.installed_item'))
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

@include('plugin.skins.default.common.installForm', ['bindInstallAction' => true])

<script>
    $(function () {
        $(document).on('click', '.__status_list li a', function (e) {
            e.preventDefault();
            $('input[name=status]').val($(this).data('value') || '');
            $(this).closest('form').submit();
        });

        $(document).on('click', '.__component_list li a', function (e) {
            e.preventDefault();
            $(this)
                .parents('.input-group-btn')
                .find('.selected-type')
                .text($(this).text());
            $('input[name="component"]').val($(this).data('value'));
            $(this).closest('form').submit();
        });
    });
</script>
