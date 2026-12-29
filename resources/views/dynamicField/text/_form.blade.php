@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     text: string
     * } $key
     * @var mixed $fieldValue
     * @var string $variant
     * @var bool $boxed
     */

    $placeholder = xe_trans($config->get('placeholder', ''));

    if ($placeholder == '') {
        $placeholder = match ($variant) {
            'email' => 'ex) example@email.com',
            'url' => 'ex) https://example.com',
            default => $placeholder,
        };
    }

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

    @if ($boxed)
        <div class="xu-form-group__box">
            @endif
            <input
                    type="{{ $variant === 'email' ? 'email' : 'text' }}"
                    name="{{ $key['text'] }}"
                    @class(['xe-form-control xu-form-group__control __xe_df __xe_df_text __xe_df_text_'.e($config->get('id'))])
                    value="{{ $fieldValue }}"
                    data-valid-name="{{ $fieldLabel }}"
                    placeholder="{{ $placeholder }}"
                    @disabled($fieldDisabled)
            />
            @if ($boxed)
        </div>
    @endif
</div>
