@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     cell_phone_number: string
     * } $key
     *
     * @var array{
     *     cell_phone_number: mixed
     * } $data
     */

    $fieldLabel = xe_trans($config->get('label'));
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['cell_phone_number'] }}"
        @class(['form-control xe-form-control __xe_df __xe_df_cellPhoneNumber __xe_df_cell_phone_number_'.e($config->get('id'))])
        value="{{ $data['cell_phone_number'] }}"
        placeholder="{{ $fieldLabel }}"
        data-valid-name="{{ $fieldLabel }}"
/>
