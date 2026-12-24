@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     url: string
     * } $key
     *
     * @var array{
     *     url: mixed
     * } $data
     */

    $placeholder = xe_trans($config->get('placeholder', ''));

    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_url __xe_df_url_'.e($config->get('id'))])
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
            type="url"
            name="{{ $key['url'] }}"
            @class(['xe-form-control xu-form-group__control __xe_df __xe_df_url __xe_df_url_'.e($config->get('id'))])
            value="{{ $data['url'] }}"
            placeholder="{{ $placeholder != '' ? $placeholder : 'ex) https://example.com' }}"
            data-valid-name="{{ $fieldLabel }}"
            @disabled($fieldDisabled)
    />
</div>
