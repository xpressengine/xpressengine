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
@endphp

<div class="xe-form-group xe-dynamicField">
    <label @class(['xu-form-group__label __xe_df __xe_df_url __xe_df_url_'.e($config->get('id'))])>
        {{ xe_trans($config->get('label')) }}

        @if (!$config->get('use', false))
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
        @if (xe_trans($config->get('placeholder', '')) != '') placeholder="{{ xe_trans($config->get('placeholder')) }}" @else placeholder="ex) https://example.com" @endif
            data-valid-name="{{ xe_trans($config->get('label')) }}"
            @disabled(!$config->get('use', false))
    />
</div>
