@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     num: string
     * } $key
     */

    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_number __xe_df_number_'.e($config->get('id'))])
    >
        <span>
            {{ $fieldLabel }}
        </span>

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
        $oldNumber = old($key['num']);
    @endphp

    <input
            type="text"
            name="{{ $key['num'] }}"
            @class(['xe-form-control xu-form-group__control __xe_df __xe_df_number __xe_df_number_'.e($config->get('id'))])
            value="{{ is_numeric($oldNumber) ? $oldNumber : '' }}"
            data-valid-name="{{ $fieldLabel }}"
            placeholder="{{ xe_trans($config->get('placeholder', '')) }}"
            @disabled($fieldDisabled)
    />
</div>
