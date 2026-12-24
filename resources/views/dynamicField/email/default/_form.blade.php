@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     email: string
     * } $key
     * @var mixed $fieldValue
     * @var bool $boxed
     */

    $fieldLabel = xe_trans($config->get('label'));
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['xu-form-group__label __xe_df __xe_df_email __xe_df_email_'.e($config->get('id'))])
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
                type="email"
                name="{{ $key['email'] }}"
                @class([
                    'xe-form-control',
                    'xu-form-group__control' => $boxed,
                    '__xe_df __xe_df_email __xe_df_email_'.e($config->get('id')),
                ])
                value="{{ $fieldValue }}"
                placeholder="ex) example@email.com"
                data-valid-name="{{ $fieldLabel }}"
                @disabled($fieldDisabled)
        />
    @if ($boxed)
        </div>
    @endif
</div>
