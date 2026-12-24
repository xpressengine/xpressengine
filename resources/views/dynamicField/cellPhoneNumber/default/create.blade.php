@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     cell_phone_number: string
     * } $key
     */

    $fieldId = $config->get('id');
    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_number __xe_df_cell_phone_number_'.e($fieldId)])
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

    @php
        $oldPhone = old($key['cell_phone_number']);
    @endphp

    <input
            type="text"
            name="{{ $key['cell_phone_number'] }}"
            @class(['xe-form-control xu-form-group__control __xe_df __xe_df_cell_phone_number __xe_df_cell_phone_number_'.e($fieldId)])
            value="{{ is_string($oldPhone) ? $oldPhone : '' }}"
            data-valid-name="{{ $fieldLabel }}"
            placeholder="{{ xe_trans($config->get('placeholder', '')) }}"
            @disabled($fieldDisabled)
    />
</div>
