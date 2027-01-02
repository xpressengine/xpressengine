@php
    use Xpressengine\Theme\Values\ThemeInstanceName;
    use App\Facades\XeFrontend;

    /**
     * @var array<string, \Xpressengine\Theme\ThemeEntity> $themes
     * @var \Xpressengine\Theme\ThemeEntity|null $blankTheme
     *
     * @var array{
     *     desktop: mixed,
     *     mobile: mixed
     * } $selectedThemeId
     *
     * @var string $prefix
     * @var string $id
     * @var \Xpressengine\Theme\ThemeEntity $theme
     * @var array<string, \Xpressengine\Config\ConfigEntity> $configs
     * @var string $configId
     * @var \Xpressengine\Config\ConfigEntity $config
     */

    expose_trans('xe::confirmThemeDelete');
@endphp

<div class="theme-selector __xe_theme-selector">
    <input
            type="hidden"
            name="{{ $prefix . 'desktop' }}"
            value="{{ $selectedThemeId['desktop'] }}"
    />
    <input
            type="hidden"
            name="{{ $prefix . 'mobile' }}"
            value="{{ $selectedThemeId['mobile'] }}"
    />

    <ul class="theme-select-list">
        @if ($blankTheme != null)
            <li class="theme-item blank-theme-item">
                <strong
                        class="blank-theme-item__text ellipsis"
                >
                    {{ $blankTheme->getTitle() }}
                </strong>
                <div class="skin-select-btn">
                    <button
                            type="button"
                            @class([
                                '__xe_blank-theme-btn btn btn-default btn-sm',
                                'on' => $selectedThemeId['desktop'] === $blankTheme->getId()
                                    && $selectedThemeId['mobile'] === $blankTheme->getId(),
                            ])
                            data-config-id="{{ $blankTheme->getId() }}"
                    >
                        <span class="hidden-xs">
                            {{ xe_trans('xe::disuse') }}
                        </span>
                        <span class="visible-xs">
                            {{ xe_trans('xe::disuse') }}
                        </span>
                    </button>
                </div>

                @if ($configs = XeTheme::getThemeInstanceList($blankTheme->getId()))
                    @foreach ($configs as $configId => $config)
                        <div class="skin-select-btn">
                            <button
                                    type="button"
                                    @class([
                                        '__xe_desktop-theme-btn btn btn-default btn-sm',
                                        'on' => $selectedThemeId['desktop'] === $configId,
                                    ])
                                    data-config-id="{{ $configId }}"
                            ><i class="xi-tv visible-xs"></i><span class="hidden-xs"><i
                                        class="xi-check"
                                    ></i>Desktop</span>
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
                            ><i class="xi-mobile visible-xs"></i><span class="hidden-xs"><i
                                        class="xi-check"
                                    ></i>Mobile</span>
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
                    <strong class="ellipsis">
                        {{ $theme->getTitle() }}
                    </strong>
                    <p>
                        {{ $theme->getDescription() }}
                    </p>
                </div>
                <ul>
                    @if ($configs = XeTheme::getThemeInstanceList($theme->getId()))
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
                                        <span class="hidden-xs">
                                            <i class="xi-check"></i>Desktop
                                        </span>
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
                                        <span class="hidden-xs">
                                            <i class="xi-check"></i>Mobile
                                        </span>
                                    </button>
                                </div>
                                <strong
                                        class="ellipsis"
                                >
                                    {{ $config->get('_configTitle', xe_trans('xe::default')) }}
                                </strong>
                                <div class="btn-right">
                                    @if ($theme->hasSetting())
                                        <a
                                                href="{{ route('settings.theme.config', ['theme' => $configId]) }}"
                                                class="btn btn-link"
                                        >
                                            <i class="xi-cog"></i><span class="hidden-xs">{{ xe_trans('xe::modify') }}</span>
                                        </a>
                                    @endif
                                    @if (request()->routeIs('settings.edit.theme'))
                                        <button type="submit" form="theme-preview" class="btn btn-link"
                                                name="configId" value="{{ $configId }}">
                                            <i class="xi-search"></i><span class="hidden-xs">{{ xe_trans('xe::preview') }}</span>
                                        </button>
                                    @endif
                                    @if (!ThemeInstanceName::isDefault((string) $configId))
                                        <button
                                                type="button"
                                                class="btn btn-link __xe_theme_config_delete"
                                                data-id="{{ $configId }}"
                                                data-url="{{ route('settings.theme.config') }}"
                                        >
                                            <i class="xi-trash"></i><span class="hidden-xs">{{ xe_trans('xe::delete') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    @elseif(!$theme->hasSetting())
                        <li>
                            <div class="skin-select-btn">
                                <button
                                        type="button"
                                        @class([
                                            '__xe_desktop-theme-btn btn btn-default btn-sm',
                                            'on' => $selectedThemeId['desktop'] === $theme->getId(),
                                        ])
                                        data-config-id="{{ $theme->getId() }}"
                                >
                                    <i class="xi-tv visible-xs"></i>
                                    <span class="hidden-xs">
                                        <i class="xi-check"></i>Desktop
                                    </span>
                                </button>
                            </div>
                            <div class="skin-select-btn">
                                <button
                                        type="button"
                                        @class([
                                            '__xe_mobile-theme-btn btn btn-default btn-sm',
                                            'on' => $selectedThemeId['mobile'] === $theme->getId(),
                                        ])
                                        data-config-id="{{ $theme->getId() }}"
                                >
                                    <i class="xi-mobile visible-xs"></i>
                                    <span class="hidden-xs">
                                        <i class="xi-check"></i>Mobile
                                    </span>
                                </button>
                            </div>
                        </li>
                    @endif

                    @if ($theme->hasSetting())
                        <li class="theme-new-config-area">
                            <button
                                    data-theme-id="{{ $theme->getId() }}"
                                    type="button"
                                    data-toggle="modal"
                                    data-target="#addConfig"
                                    class="btn btn-default"
                            >
                                {{ xe_trans('xe::addNewInstance') }}
                            </button>
                        </li>
                    @endif
                </ul>
            </li>
        @endforeach
    </ul>
</div>

{{-- Theme configuration modal --}}
@php
    XeFrontend::html('theme.config')->content('
<div id="addConfig" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <form action="'.e(route('settings.theme.config')).'" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="'.e(xe_trans('xe::close')).'"><span aria-hidden="true">&times;</span></button>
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
            </div>
        </form>
    </div>
</div>
')->load();

    XeFrontend::html('theme.selector')->content(
        "
<script>
    jQuery(function ($) {
      const selector = '.__xe_theme-selector';

      $(selector)
        .off('click.xeTheme')
        .on('click.xeTheme', '[data-config-id]', function () {
          const root = this.closest(selector);
          if (this.classList.contains('__xe_blank-theme-btn')) {
            $(root).children('input[type=hidden]').val(this.dataset.configId);
            $(root).find('[data-config-id]').removeClass('on');
            $(this).addClass('on');
            return;
          }
          $(root).find('.__xe_blank-theme-btn').removeClass('on');
          const device = this.classList.contains('__xe_mobile-theme-btn')
            ? 'mobile'
            : 'desktop';

          $(root)
            .children('input[name$=' + device + ']')
            .val(this.dataset.configId);
          $(root)
            .find('.__xe_' + device + '-theme-btn')
            .removeClass('on');
          $(this).addClass('on');
        });
      $('#addConfig')
        .off('.xeTheme')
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

<script>
    $('.__xe_theme_config_delete')
      .off('click.xeThemeDelete')
      .on('click.xeThemeDelete', function (event) {
        event.preventDefault();
        if (!confirm(window.XE.Lang.trans('xe::confirmThemeDelete'))) {
          return;
        }

        const url = $(this).data('url');
        const themeId = $(this).data('id');

        const $item = $(this).closest('li');

        window.XE
          .delete(url, {
            theme: themeId,
          })
          .then(function () {
            $item.remove();
          });
      });
</script>
