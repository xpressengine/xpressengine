@php
    use Xpressengine\Plugin\PluginEntity;

    /**
     * @var array<string, PluginEntity> $plugins
     * @var PluginEntity $plugin
     * @var array<string, class-string> $targets
     * @var string $key
     * @var class-string $class
     * @var mixed $name
     */
@endphp

<form action="{{ route('settings.plugins.manage.make.skin') }}" method="post">
    @csrf

    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::skin').' '.xe_trans('xe::create')])

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">

            @include('plugin.skins.default.index._componentFields', [
                'componentType' => 'skin',
                'componentLabel' => xe_trans('xe::skin'),
            ])
            <div class="input-group">
                <label>
                    {{ xe_trans('xe::target') }} ID
                </label>

                <select name="target" class="form-control">
                    <option value="__direct">
                        {{ xe_trans('xe::directInput') }}
                    </option>

                    @foreach ($targets as $key => $class)
                        @php
                            $name = $class::getComponentInfo('name');
                        @endphp

                        <option value="{{ $key }}">
                            {{ $key . ($name ? '[' . $name . ']' : '') }}
                        </option>
                    @endforeach
                </select>
                <input
                        type="text"
                        class="form-control"
                        name="target_direct"
                />
                <p class="help-block">
                    {{ xe_trans('xe::selectTargetIDToCreateSkin') }}
                </p>
            </div>

            @include('common._modalOptionsToggle')
            @include('plugin.skins.default.index._componentOptions', [
                'componentType' => 'skin',
                'componentClass' => 'Skin',
            ])
        </div>
    </div>
    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::create')])
</form>

@include('common._modalOptionsScript')

<script>
    jQuery(function ($) {
        $('select[name=target]')
            .off('change.xeSkinTarget')
            .on('change.xeSkinTarget', function () {
                const direct = this.value === '__direct';
                const $input = $(this.form)
                    .find('input[name=target_direct]')
                    .prop('disabled', !direct);
                if (direct) {
                    $input.trigger('focus');
                }
            });
    });
</script>
