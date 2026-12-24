@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     text: string
     * } $key
     */

    $placeholder = xe_trans($config->get('placeholder', ''));

    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_text __xe_df_text_'.e($config->get('id'))])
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

    <div class="xu-form-group__box">
        <input
                type="email"
                name="{{ $key['text'] }}"
                @class(['xe-form-control xu-form-group__control __xe_df __xe_df_text __xe_df_text_'.e($config->get('id'))])
                value=""
                data-valid-name="{{ $fieldLabel }}"
                placeholder="{{ $placeholder != '' ? $placeholder : 'ex) example@email.com' }}"
                @disabled($fieldDisabled)
        />
    </div>
</div>
