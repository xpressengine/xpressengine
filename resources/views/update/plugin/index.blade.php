@php
    /**
     * @var array<array-key, \Xpressengine\Plugin\PluginEntity> $plugins
     * @var \Xpressengine\Plugin\PluginEntity $plugin
     */
@endphp

<h3>
    {{ xe_trans('xe::updatePlugin') }}
</h3>
@if (count($plugins) < 1)
    <div class="panel">
        <div class="panel-body">
            <div>
                <p class="help-block">
                    {{ xe_trans('xe::noExtensionToUpdate') }}
                </p>
                <a
                        href="{{ route('settings.extension.install') }}"
                >
                    {{ xe_trans('xe::installNewExtension') }}
                </a>
            </div>

            <div>
                <p class="help-block">
                    {{ xe_trans('xe::noThemeToUpdate') }}
                </p>
                <a
                        href="{{ route('settings.theme.install') }}"
                >
                    {{ xe_trans('xe::installNewTheme') }}
                </a>
            </div>
        </div>
    </div>
@else
    <form
            id="__xe_form-update-plugins"
            action="{{ route('settings.plugins.manage.update') }}"
            method="post"
    >
        @csrf
        <div class="panel">

            <div class="panel-body">
                <p class="help-block">
                    {{ xe_trans('xe::selectPluginToUpdateAndClick') }}
                </p>
                <button type="submit" class="xe-btn xe-btn-positive-outline xe-btn-lg">
                    {{ xe_trans('xe::updatePlugin') }}
                </button>
            </div>

            <div style="padding: 14px 20px;">
                <label class="xe-label">
                    <input type="checkbox" class="__xe_chk-all">
                    <span class="xe-input-helper"></span>
                    <span class="xe-label-text">
                        {{ xe_trans('xe::selectAll') }}
                    </span>
                </label>
            </div>

            <ul class="list-group list-plugin">
                @foreach ($plugins as $plugin)
                    @include('update.plugin.item')
                @endforeach
            </ul>
        </div>
    </form>

    <script>
        jQuery(function ($) {
            const $form = $('#__xe_form-update-plugins');

            $form.find('.__xe_chk-all').on('change', function () {
                const $items = $('input[type=checkbox]', $(this).closest('form')).not(this);

                $items.prop('checked', this.checked);
            });

            $form.on('submit', function (event) {
                const $items = $('input[type=checkbox]:checked', this).not('.__xe_chk-all');

                if ($items.length < 1) {
                    event.preventDefault();
                    return false;
                }
            });
        });
    </script>
@endif
