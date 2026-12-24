@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     num: mixed
     * } $data
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_number __xe_df_number_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}
    </label>
    <span
            @class(['__xe_df __xe_df_number __xe_df_number_'.e($config->get('id'))])
    >
        {{ $data['num'] }}
    </span>
</div>
