@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     boolean: string
     * } $key
     *
     * @var array{
     *     boolean: int|string
     * } $data
     */
@endphp

<select
        name="{{ $key['boolean'] }}"
        @class(['xe-form-control form-control __xe_df __xe_df_boolean __xe_df_boolean_'.e($config->get('id'))])
        data-valid-name="{{ xe_trans($config->get('label')) }}"
>
    <option value="">
        {{ xe_trans($config->get('label')) }}
    </option>
    {{-- blade-formatter-disable --}}
    <option value="1" @selected($data['boolean'] === 1)>{{ $config->get('radioLabelYes') ?: xe_trans('xe::yes') }}</option>
    {{-- blade-formatter-enable --}}
    {{-- blade-formatter-disable --}}
    <option value="0" @selected($data['boolean'] === 0)>{{ $config->get('radioLabelNo') ?: xe_trans('xe::no') }}</option>
    {{-- blade-formatter-enable --}}
</select>
