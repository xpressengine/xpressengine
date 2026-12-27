@php
    /**
     * @var bool $editing
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     boolean: string
     * } $key
     *
     * @var array{
     *     boolean: mixed
     * } $data
     */

    $fieldDisabled = !$config->get('use', false);

    $fieldLabel = xe_trans($config->get('label'));
@endphp

<div class="xe-form-group xe-dynamicField">
    <div>
        <div class="xe-form-inline __xe-input-group">
            <label class="xe-label">
                <strong>
                    {{ $fieldLabel }}
                </strong>

                @if ($fieldDisabled)
                    @include('dynamicField.userActivateLink')
                @endif
            </label>
            <label class="xe-label">
                <input
                        type="radio"
                        name="{{ $key['boolean'] }}"
                        @class(['__xe_df __xe_df_boolean __xe_df_boolean_'.e($config->get('id'))])
                        value="1"
                        @checked($editing && $data['boolean'] === 1)
                        @disabled($fieldDisabled)
                        data-valid-name="{{ $fieldLabel }}"
                />

                <span class="xe-input-helper"></span>
                <span
                        class="xe-label-text"
                >
                    {{ $config->get('radioLabelYes') ?: xe_trans('xe::yes') }}
                </span>
            </label>

            <label class="xe-label">
                <input
                        type="radio"
                        name="{{ $key['boolean'] }}"
                        @class(['__xe_df __xe_df_boolean __xe_df_boolean_'.e($config->get('id'))])
                        value="0"
                        @checked($editing && $data['boolean'] === 0)
                        @disabled($fieldDisabled)
                        data-valid-name="{{ $fieldLabel }}"
                >

                <span class="xe-input-helper"></span>
                <span
                        class="xe-label-text"
                >
                    {{ $config->get('radioLabelNo') ?: xe_trans('xe::no') }}
                </span>
            </label>
        </div>
    </div>

    @if ($config->get('skinDescription') !== '')
        <small>
            {{ $config->get('skinDescription') }}
        </small>
    @endif
</div>
