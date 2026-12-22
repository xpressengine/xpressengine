@use('App\Facades\XeFrontend')

<div class="theme-selector __xe_theme-selector">
    <input
        type="hidden"
        name="{{ $prefix . 'desktop' }}"
        value="{{ $selectedThemeId['desktop'] }}"
    >
    <input
        type="hidden"
        name="{{ $prefix . 'mobile' }}"
        value="{{ $selectedThemeId['mobile'] }}"
    >
    <ul class="theme-select-list">
        @if ($blankTheme != null)
            <li class="theme-item blank-theme-item">
                <strong
                    class="blank-theme-item__text ellipsis">{{ $blankTheme->getTitle() }}</strong>

                @if ($configs = app('xe.theme')->getThemeConfigList($blankTheme->getId()))
                    @foreach ($configs as $configId => $config)
                        <div class="skin-select-btn">
                            <button
                                type="button"
                                @class([
                                    '__xe_desktop-theme-btn btn btn-default btn-sm',
                                    'on' => $selectedThemeId['desktop'] === $configId,
                                ])
                                data-config-id="{{ $configId }}"
                            >
                                <i class="xi-tv visible-xs"></i>
                                <span class="hidden-xs"><i class="xi-check"></i>Desktop</span>
                            </button>
                        </div>
                        <div class="skin-select-btn">
                            <button
                                type="button"
                                @class([
                                    '__xe_mobile-theme-btn btn btn-default btn-sm',
                                    'on' => $selectedThemeId['mobile'] === $configId,
                                ])
                                data-config-id="{{ $configId }}"
                            >
                                <i class="xi-mobile visible-xs"></i>
                                <span class="hidden-xs"><i class="xi-check"></i>Mobile</span>
                            </button>
                        </div>
                    @endforeach
                @endif

            </li>
        @endif

        @foreach ($themes as $id => $theme)
            <li class="theme-item">
                <div class="theme-desc">
                    <img
                        src="{{ asset($theme->getScreenshot() ?: 'assets/core/common/img/default_image_196x140.jpg') }}"
                        alt="screenshot"
                        class="hidden-xs"
                        width="98"
                        height="70"
                    >
                    <strong class="ellipsis">{{ $theme->getTitle() }}</strong>
                    <p>{{ $theme->getDescription() }}</p>
                </div>
                <ul>
                    @if ($configs = app('xe.theme')->getThemeConfigList($theme->getId()))
                        @foreach ($configs as $configId => $config)
                            <li @class(['on' => $selectedThemeId['desktop'] === $configId])>
                                <div class="skin-select-btn">
                                    <button
                                        type="button"
                                        @class([
                                            '__xe_desktop-theme-btn btn btn-default btn-sm',
                                            'on' => $selectedThemeId['desktop'] === $configId,
                                        ])
                                        data-config-id="{{ $configId }}"
                                    >
                                        <i class="xi-tv visible-xs"></i>
                                        <span class="hidden-xs"><i
                                                class="xi-check"></i>Desktop</span>
                                    </button>
                                </div>
                                <div class="skin-select-btn">
                                    <button
                                        type="button"
                                        @class([
                                            '__xe_mobile-theme-btn btn btn-default btn-sm',
                                            'on' => $selectedThemeId['mobile'] === $configId,
                                        ])
                                        data-config-id="{{ $configId }}"
                                    >
                                        <i class="xi-mobile visible-xs"></i>
                                        <span class="hidden-xs"><i
                                                class="xi-check"></i>Mobile</span>
                                    </button>
                                </div>
                                <strong
                                    class="ellipsis">{{ $config->get('_configTitle', xe_trans('xe::default')) }}</strong>
                                <div class="btn-right">
                                    @if ($theme->hasSetting())
                                        <a href="{{ route('settings.theme.config', ['theme' => $configId]) }}"
                                            class="btn btn-link"
                                        >
                                            <i class="xi-cog"></i>
                                            <span
                                                class="hidden-xs">{{ xe_trans('xe::modify') }}</span>
                                        </a>
                                    @endif
                                    {{--                                    <a href="{{ route('settings.theme.set_preview', ['configId' => $configId]) }}" target="_blank" class="btn btn-link"><i class="xi-search"></i><span class="hidden-xs">{{xe_trans('xe::preview')}}</span></a> --}}
                                    <button
                                        type="button"
                                        class="btn btn-link __xe_theme_config_delete"
                                        aria-label="{{ xe_trans('xe::delete') }}"
                                        data-id="{{ $configId }}"
                                        data-url="{{ route('settings.theme.config') }}"
                                    >
                                        <i class="xi-trash"></i>
                                        <span class="hidden-xs">{{ xe_trans('xe::delete') }}</span>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                        @if ($theme->hasSetting())
                            <li class="theme-new-config-area">
                                <button
                                    data-theme-id="{{ $theme->getId() }}"
                                    type="button"
                                    data-toggle="modal"
                                    data-target="#addConfig"
                                    class="btn btn-default"
                                >{{ xe_trans('xe::addNewInstance') }}</button>
                            </li>
                        @endif
                    @endif
                </ul>
            </li>
        @endforeach
    </ul>
</div>

@php
    XeFrontend::html('theme.config')->content('
<div id="addConfig" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <form action="'.e(route('settings.theme.config')).'" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title">'.xe_trans('xe::addNewThemeInstance').'</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="theme" value="">
                    '. csrf_field() .'
                    '. uio('formText', [
                        'label' => xe_trans('xe::themeInstanceName'),
                        'name' => 'title',
                    ]) .'
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">'.xe_trans('xe::cancel').'</button>
                    <button type="submit" class="btn btn-primary __xe_submit_btn" data-loading-text="추가중..">'.xe_trans('xe::add').'</button>
                </div>
            </div><!-- /.modal-content -->
        </form>
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->
')->load();

    XeFrontend::html('theme.selector')->content(
        "
<script>
    jQuery(function ($) {
        const selector = '.__xe_theme-selector';
        $(selector).off('click.xeTheme').on('click.xeTheme', '[data-config-id]', function () {
            const root = this.closest(selector);
            const device = this.classList.contains('__xe_mobile-theme-btn') ? 'mobile' : 'desktop';
            $(root).children('input[name$=' + device + ']').val(this.dataset.configId);
            $(root).find('.__xe_' + device + '-theme-btn').removeClass('on');
            $(this).addClass('on');
        });
        $('#addConfig').off('.xeTheme')
            .on('show.bs.modal.xeTheme', function (event) {
                if (event.relatedTarget) {
                    $(this).find('[name=theme]').val(event.relatedTarget.dataset.themeId);
                }
            })
            .on('submit.xeTheme', 'form', function () {
                $(this).find('.__xe_submit_btn').button('loading');
            });
    });
</script>
",
    )->load();
@endphp

{{ expose_trans('xe::confirmThemeDelete') }}

<script>
    $('.__xe_theme_config_delete').off('click.xeThemeDelete').on('click.xeThemeDelete', function (event) {
        event.preventDefault();
        if (!confirm(window.XE.Lang.trans('xe::confirmThemeDelete'))) {
            return;
        }

        const url = $(this).data('url')
        const themeId = $(this).data('id')

        const $item = $(this).closest('li');
        window.XE.delete(url, {
            theme: themeId
        }).then(function () {
            $item.remove();
        })
    })
</script>
