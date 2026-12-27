@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     postcode: mixed,
     *     address1: mixed,
     *     address2: mixed
     * } $data
     */
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_address __xe_df_address_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}
    </label>
    <span>
        {{ $data['address1'] }}
        {{ $data['address2'] }}
    </span>
</div>
