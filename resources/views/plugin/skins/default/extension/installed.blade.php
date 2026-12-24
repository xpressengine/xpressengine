@php
    use Request as GlobalRequest;
    use Illuminate\Support\Facades\Request;

    /**
     * @var array<string, \Xpressengine\Plugin\PluginEntity> $extensions
     * @var \Xpressengine\Plugin\PluginEntity $item
     * @var \Xpressengine\Plugin\PluginHandler $handler
     * @var array<string, array<string, mixed>> $unresolvedComponents
     * @var array<string, string> $componentTypes
     * @var string $key
     * @var string $component
     */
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
                value="{{ GlobalRequest::query('status') }}"
        />

        <input
                type="hidden"
                name="component"
                value="{{ GlobalRequest::query('component') }}"
        />

        <div class="col-sm-12">
            <div class="admin-tab-info">
                <ul class="admin-tab-info-list __status_list" role="tablist">
                    <li
                            @class(['on' => Request::query('status', null) === null])
                            role="presentation"
                    >
                        <a
                                href="#"
                                class="admin-tab-info-list__link"
                                role="tab"
                                aria-selected="{{ Request::query('status', null) === null ? 'true' : 'false' }}"
                                data-type="sale_type"
                        >
                            {{ xe_trans('xe::all') }}
                        </a>
                    </li>

                    <li
                            @class(['on' => Request::query('status') === 'activated'])
                            role="presentation"
                    >
                        <a
                                href="#"
                                class="admin-tab-info-list__link"
                                role="tab"
                                aria-selected="{{ Request::query('status') === 'activated' ? 'true' : 'false' }}"
                                data-type="sale_type"
                                data-value="activated"
                        >
                            {{ xe_trans('xe::active') }}
                        </a>
                    </li>

                    <li
                            @class(['on' => Request::query('status') === 'deactivated'])
                            role="presentation"
                    >
                        <a
                                href="#"
                                class="admin-tab-info-list__link"
                                role="tab"
                                aria-selected="{{ Request::query('status') === 'deactivated' ? 'true' : 'false' }}"
                                data-type="sale_type"
                                data-value="deactivated"
                        >
                            {{ xe_trans('xe::inactive') }}
                        </a>
                    </li>
                </ul>
            </div>

            <div class="panel-group" style="margin-bottom: 0; border-bottom: 0">
                <div class="panel" style="border-bottom: 0">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <div class="btn-group">
                                <button
                                        class="btn btn-default __xe_check_all"
                                        type="button"
                                        aria-label="{{ xe_trans('xe::selectAll') }}"
                                >
                                    {{ xe_trans('xe::selectAll') }}
                                </button>
                            </div>

                            <div class="btn-group __xe_control_btn">
                                <button
                                        type="button"
                                        data-url="{{ route('settings.plugins.manage.activate') }}"
                                        class="btn btn-default on __xe_activate_plugin"
                                        disabled
                                >
                                    <span>{{ xe_trans('xe::activate') }}</span>
                                </button>

                                <button
                                        type="button"
                                        data-url="{{ route('settings.plugins.manage.deactivate') }}"
                                        class="btn btn-default on __xe_deactivate_plugin"
                                        disabled
                                >
                                    <span>{{ xe_trans('xe::deactivate') }}</span>
                                </button>

                                <button
                                        type="button"
                                        data-url="{{ route('settings.plugins.manage.delete') }}"
                                        class="btn btn-default on __xe_remove_plugin"
                                        disabled
                                >
                                    <span>{{ xe_trans('xe::delete') }}</span>
                                </button>
                            </div>
                        </div>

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
                                            @if (Request::query('component', null) !== null)
                                                {{ $componentTypes[Request::query('component')] }}
                                            @else
                                                {{ xe_trans('xe::supportingComponents') }}
                                            @endif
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
                                            <li@class(['active' => Request::query('component') == $key])>
                                                <a href="#" data-value="{{ $key }}">
                                                    {{ $component }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="search-input-group">
                                    <input
                                            type="text"
                                            class="form-control"
                                            placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                            name="query"
                                            value="{{ Request::query('query') }}"
                                            aria-label="{{ xe_trans('xe::search') }}"
                                    >

                                    @if (Request::query('query'))
                                        <a
                                                class="btn-link"
                                                href="{{ request()->fullUrlWithQuery(['query' => null]) }}"
                                                style="right: 11px; height: 26px"
                                                aria-label="{{ xe_trans('xe::search') }} {{ xe_trans('xe::delete') }}"
                                        >
                                            <i class="xi-close"></i>

                                            <span class="sr-only">
                                                {{ xe_trans('xe::search') }}
                                            </span>
                                        </a>
                                    @endif
                                </div>

                                <span class="input-group-btn">
                                    <button
                                            type="submit"
                                            class="btn btn-default"
                                            aria-label="{{ xe_trans('xe::search') }}"
                                    >
                                        <i class="xi-search"></i>
                                    </button>
                                </span>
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

<form
        action="{{ route('settings.plugins.install') }}"
        method="POST"
        id="xe-install-plugin"
>
    @csrf

    <input type="hidden" name="pluginId[]">
</form>

<script>
    $(function () {
        $(document).on('click', '.plugin-install', function () {
            const $form = $('#xe-install-plugin');
            const pluginId = $(this).data('target');

            $form.find('[name="pluginId[]"]').val(pluginId);
            $form.submit();
        });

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
