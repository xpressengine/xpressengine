@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     text: string
     * } $key
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label @class(['xu-form-group__label __xe_df __xe_df_text __xe_df_text_'.e($config->get('id'))])>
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

    <div class="xu-form-group__box">
        <input
                type="email"
                name="{{ $key['text'] }}"
                @class(['xe-form-control xu-form-group__control __xe_df __xe_df_text __xe_df_text_'.e($config->get('id'))])
                value=""
                data-valid-name="{{ xe_trans($config->get('label')) }}"
            @if (xe_trans($config->get('placeholder', '')) != '') placeholder="{{ xe_trans($config->get('placeholder')) }}" @else placeholder="ex) example@email.com" @endif
                @disabled(!$config->get('use', false))
        />
    </div>
</div>
