@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     cell_phone_number: string
     * } $key
     *
     * @var array{
     *     cell_phone_number: mixed
     * } $data
     */

    $fieldId = $config->get('id');
    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
    $placeholder = $config->get('placeholder', '');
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

    <input
            type="text"
            name="{{ $key['cell_phone_number'] }}"
            @class(['xe-form-control xu-form-group__control __xe_df __xe_df_cell_phone_number __xe_df_cell_phone_number_'.e($fieldId)])
            value="{{ $data['cell_phone_number'] }}"
            data-valid-name="{{ $fieldLabel }}"
            @if ($placeholder != '')
                placeholder="{{ xe_trans($placeholder) }}"
            @endif
            @disabled($fieldDisabled)
    />
</div>
