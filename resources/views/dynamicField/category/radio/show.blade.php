@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     item_id: mixed,
     *     selectedItemText: string|null
     * } $data
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_category __xe_df_category_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}
    </label>
    <span
            @class(['__xe_df __xe_df_category __xe_df_category_'.e($config->get('id'))])
    >
        {{ xe_trans($data['selectedItemText']) }}
    </span>
</div>
