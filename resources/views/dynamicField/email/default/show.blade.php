@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     email: mixed
     * } $data
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_email __xe_df_email_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}
    </label>
    <span
            @class(['__xe_df __xe_df_email __xe_df_email_'.e($config->get('id'))])
    >
        {{ $data['email'] }}
    </span>
</div>
