@php
    use Xpressengine\Config\ConfigEntity;
    use Xpressengine\Theme\ThemeEntity;
    use Xpressengine\Theme\Values\ThemeInstanceName;

    /**
     * @var ThemeEntity $theme
     * @var ConfigEntity|null $config
     * @var string $themeSettingHtml
     */
    $themeConfigId = (string) request()->query('theme');
    $configTitle = $config?->get('_configTitle') ?? xe_trans('xe::default');
    $isDefaultThemeConfig = ThemeInstanceName::isDefault($themeConfigId);
    $htmlFields = [
        '_configHeaderHtml' => ['xe::headerHtml', 'xe::headerHtmlDescription'],
        '_configFooterHtml' => ['xe::footerHtml', 'xe::footerHtmlDescription'],
    ];
@endphp

@section('page_title')
    <h2>{{ $theme->getTitle() }} - {{ $configTitle }}</h2>
@endsection

@section('page_description')
    <small>{{ xe_trans('xe::themeSettingsDescription') }}</small>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <form
                    id="setting-form"
                    class="form"
                    action="{{ route('settings.theme.config.update', ['theme' => $themeConfigId]) }}"
                    method="post"
                    enctype="multipart/form-data"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_configId" value="{{ $themeConfigId }}">

                <div class="panel-group">
                    <div class="panel">
                        <div class="panel-body">
                            {{ uio('formText', [
                                'name' => '_configTitle',
                                'value' => old('_configTitle', $configTitle),
                                'label' => xe_trans('xe::changeThemeInstanceName'),
                            ]) }}
                        </div>
                    </div>
                </div>

                {!! $themeSettingHtml !!}

                <div class="panel-group">
                    <div class="panel">
                        <div class="panel-body">
                            <div class="row">
                                @foreach ($htmlFields as $name => [$label, $description])
                                    <div class="col-sm-6">
                                        <div class="form-group" role="group" aria-labelledby="{{ $name }}-label">
                                            <div class="clearfix">
                                                <label id="{{ $name }}-label">
                                                    {{ xe_trans($label) }}
                                                    <small>{{ xe_trans($description) }}</small>
                                                </label>
                                            </div>
                                            {!! uio('langTextArea', [
                                                'name' => $name,
                                                'langKey' => old($name, $config?->get($name)),
                                            ]) !!}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pull-right">
                    @unless ($isDefaultThemeConfig)
                        <button
                                type="button"
                                form="delete-theme-config"
                                class="__xe_btn-delete btn btn-danger"
                                data-confirm-message="{{ (string) xe_trans('xe::confirmThemeDelete') }}"
                        >
                            {{ xe_trans('xe::delete') }}
                        </button>
                    @endunless
                    <button type="submit" class="btn btn-primary">
                        {{ xe_trans('xe::save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div
        id="addConfig"
        class="modal fade"
        tabindex="-1"
        role="dialog"
        aria-labelledby="add-config-title"
>
    <div class="modal-dialog">
        <form action="{{ route('settings.theme.config.store') }}" method="post">
            @csrf
            <input type="hidden" name="theme" value="{{ $theme->getId() }}">

            <div class="modal-content">
                <div class="modal-header">
                    <button
                            type="button"
                            class="close"
                            data-dismiss="modal"
                            aria-label="{{ xe_trans('xe::close') }}"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 id="add-config-title" class="modal-title">
                        {{ xe_trans('xe::addNewThemeInstance') }}
                    </h4>
                </div>
                <div class="modal-body">
                    {{ uio('formText', [
                        'name' => 'title',
                        'label' => xe_trans('xe::themeInstanceName'),
                    ]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        {{ xe_trans('xe::cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ xe_trans('xe::add') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@unless ($isDefaultThemeConfig)
    <form
            id="delete-theme-config"
            action="{{ route('settings.theme.config.destroy', ['theme' => $themeConfigId]) }}"
            method="post"
    >
        @csrf
        @method('DELETE')
    </form>

    <script>
        jQuery(function ($) {
            $('#setting-form .__xe_btn-delete').on('click', function () {
                if (window.confirm(this.dataset.confirmMessage)) {
                    this.form.requestSubmit();
                }
            });
        });
    </script>
@endunless
