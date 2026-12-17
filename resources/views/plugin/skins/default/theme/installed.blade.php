@use('Illuminate\Support\Facades\Request')

@section('page_title')
    <h2>{{ xe_trans('xe::installedTheme') }}</h2>
@endsection

@section('page_description')
    <small>{{ xe_trans('xe::installedThemeDescription') }}</small>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <form method="get" action="{{ route('settings.theme.installed') }}">
            <input
                type="hidden"
                name="status"
                value="{{ Request::get('status') }}"
            >

            <div class="col-sm-12">
                <div class="admin-tab-info">
                    <ul class="admin-tab-info-list __status_list">
                        <li @class(['on' => Request::get('status', null) === null])>
                            <a
                                href="#"
                                class="admin-tab-info-list__link"
                                data-type="sale_type"
                            >{{ xe_trans('xe::all') }} </a>
                        </li>
                        <li @class(['on' => Request::get('status') === 'activated'])>
                            <a
                                href="#"
                                class="admin-tab-info-list__link"
                                data-type="sale_type"
                                data-value="activated"
                            >{{ xe_trans('xe::active') }} </a>
                        </li>
                        <li @class(['on' => Request::get('status') === 'deactivated'])>
                            <a
                                href="#"
                                class="admin-tab-info-list__link"
                                data-type="sale_type"
                                data-value="deactivated"
                            >{{ xe_trans('xe::deactive') }} </a>
                        </li>
                    </ul>
                </div>

                <div class="panel-group">
                    <div class="panel">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <div class="btn-group">
                                    <button class="btn btn-default __xe_check_all"
                                        type="button">{{ xe_trans('xe::selectAll') }}</button>
                                </div>
                                <div class="btn-group __xe_controll_btn">
                                    <a href="{{ route('settings.plugins.manage.activate') }}"
                                        class="btn btn-default on __xe_activate_plugin"
                                    ><span>{{ xe_trans('xe::activate') }}</span></a>
                                    <a href="{{ route('settings.plugins.manage.deactivate') }}"
                                        class="btn btn-default on __xe_deactivate_plugin"
                                    ><span>{{ xe_trans('xe::deactivate') }}</span></a>
                                    <a href="{{ route('settings.plugins.manage.delete') }}"
                                        class="btn btn-default on __xe_remove_plugin"
                                    ><span>{{ xe_trans('xe::delete') }}</span></a>
                                </div>
                            </div>

                            <div class="pull-right text-align--right">
                                <div class="input-group search-group">
                                    <div class="search-input-group">
                                        <input
                                            type="text"
                                            class="form-control"
                                            placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                            name="query"
                                            value="{{ Request::get('query') }}"
                                        >
                                        <a
                                            class="btn-link"
                                            href="{{ request()->fullUrlWithQuery(['query' => null]) }}"
                                            style="right: 11px; height: 26px"
                                        >
                                            <i class="xi-close"></i>
                                            <span
                                                class="sr-only">{{ xe_trans('xe::search') }}</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <ul class="list-group list-plugin">
                            @foreach ($themes as $item)
                                @include($_skin::view('common.installed_item'))
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </form>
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
    $(function(){
        $(document).on('click', '.plugin-install', function() {
            $("#xe-install-plugin").find('[name="pluginId[]"]').val($(this).data('target'));
            $("#xe-install-plugin").submit();
        })

        $(document).on('click', '.__status_list li a', function() {
            $('input[name="status"]').val($(this).data('value'))
            $(this).closest('form').submit()
        })
    });
</script>
