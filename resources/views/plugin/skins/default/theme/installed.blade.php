@php
    use Xpressengine\Plugin\PluginEntity;
    use Xpressengine\Plugin\PluginHandler;

    /**
     * @var array<string, PluginEntity> $themes
     * @var PluginEntity $item
     * @var PluginHandler $handler
     * @var array<string, array<string, mixed>> $unresolvedComponents
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::installedTheme') }}
    </h2>
@stop

@section('page_description')
    <small>
        {{ xe_trans('xe::installedThemeDescription') }}
    </small>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <form
                method="get"
                action="{{ route('settings.theme.installed') }}"
                role="search"
                aria-label="{{ xe_trans('xe::installedTheme') }}"
        >
            <input
                    type="hidden"
                    name="status"
                    value="{{ request()->query('status') }}"
            />

            <div class="col-sm-12">
                @include('plugin.skins.default.installedTabs')

                <div class="panel-group">
                    <div class="panel">
                        <div class="panel-heading">
                            @include('plugin.skins.default.common.installedActions')

                            <div class="pull-right text-align--right">
                                <div class="input-group search-group">
                                    @include('plugin.skins.default.common.installedSearch')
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

@include('plugin.skins.default.common.installForm', ['bindInstallAction' => true])

<script>
    $(function () {
        $(document).on('click', '.__status_list li a', function (e) {
            e.preventDefault();

            $('input[name="status"]').val($(this).data('value') || '');
            $(this).closest('form').submit();
        });
    });
</script>
