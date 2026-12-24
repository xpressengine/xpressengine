@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     cell_phone_number: mixed
     * } $data
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_cell_phone_number __xe_df_cell_phone_number_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}
    </label>

    <span
            @class(['__xe_df __xe_df_cell_phone_number __xe_df_cell_phone_number_'.e($config->get('id'))])
    >
        {{ $data['cell_phone_number'] }}
    </span>
</div>
