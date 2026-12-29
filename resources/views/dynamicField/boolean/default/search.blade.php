@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var array{boolean: string} $key
     * @var array{boolean: int|string} $data
     */
    $fieldLabel = xe_trans($config->get('label'));
    $yesLabel = $config->get('radioLabelYes') ?: xe_trans('xe::yes');
    $noLabel = $config->get('radioLabelNo') ?: xe_trans('xe::no');
@endphp

<select
        name="{{ $key['boolean'] }}"
        @class(['xe-form-control form-control __xe_df __xe_df_boolean __xe_df_boolean_'.e($config->get('id'))])
        aria-label="{{ $fieldLabel }}"
        data-valid-name="{{ $fieldLabel }}"
>
    <option value="">
        {{ $fieldLabel }}
    </option>

    <option value="1" @selected($data['boolean'] === 1)>
        {{ $yesLabel }}
    </option>

    <option value="0" @selected($data['boolean'] === 0)>
        {{ $noLabel }}
    </option>
</select>
