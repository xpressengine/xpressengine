@php
    /**
     * @var array<string, mixed> $widgets
     * @var string|null $widget
     * @var mixed $code
     * @var array<string, \Xpressengine\Skin\SkinEntity> $skins
     * @var mixed $widgetForm
     */
@endphp

{{-- select widget --}}
<div class="widget-selector">
    {{ uio('formSelect', [
        'label' => xe_trans('xe::widget'),
        'class' => '__xe_select_widget',
        'name' => 'widget',
        'options' => $widgets,
        'selected' => $widget ?? null,
    ]) }}
</div>

{{-- select skin --}}

<div
        class="widget-skins"
        data-url="{{ route('settings.widget.skin') }}"
        @if (isset($code))
            data-widget="{{ $widget }}"
            data-code="{{ json_enc($code, JSON_HEX_AMP) }}"
        @endif
>
    @isset($skins)
        @include('widget.skins', ['setup' => true])
    @endisset
</div>

{{-- form fields --}}
<div class="widget-form">
    @isset($widgetForm)
        @include('widget.form')
    @endisset
</div>

<script>
    $(function () {
        const _$selectWidget = $('.__xe_select_widget');

        _$selectWidget.ready(function () {
            _hideDirectStore();
        });

        _$selectWidget.on('change', function () {
            _hideDirectStore();
        });

        function _hideDirectStore() {
            if (_$selectWidget.val()) {
                $('.xe-panel--direct-store').hide();
            } else {
                $('.xe-panel--direct-store').show();
            }
        }
    });
</script>
