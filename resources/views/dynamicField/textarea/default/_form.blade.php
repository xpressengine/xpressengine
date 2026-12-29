@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     text: string
     * } $key
     * @var mixed $fieldValue
     */

    $rows = $config->get('skinRows');
    $cols = $config->get('skinCols');
    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_textarea __xe_df_textarea_'.e($config->get('id'))])
    >
        {{ $fieldLabel }}

        @if ($fieldDisabled)
            @include('dynamicField.userActivateLink')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>
            {{ $config->get('skinDescription') }}
        </small>
    @endif

    <textarea
            name="{{ $key['text'] }}"
            @class(['xe-form-control xu-form-group__control __xe_df __xe_df_textarea __xe_df_textarea_'.e($config->get('id'))])
            placeholder="{{ xe_trans($config->get('placeholder', '')) }}"
            data-valid-name="{{ $fieldLabel }}"
            @if ($rows > 0)
                rows="{{ $rows }}"
            @endif
            @if ($cols > 0)
                cols="{{ $cols }}"
            @endif
            @disabled($fieldDisabled)
    >{{ $fieldValue }}</textarea>
</div>
