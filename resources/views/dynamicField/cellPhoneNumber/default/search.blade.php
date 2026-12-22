@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     cell_phone_number: string
     * } $key
     */
    /**
     * @var array{
     *     cell_phone_number: mixed
     * } $data
     */
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['cell_phone_number'] }}"
        class="form-control xe-form-control __xe_df __xe_df_cellPhoneNumber __xe_df_cell_phone_number_{{ $config->get('id') }}"
        value="{{ $data['cell_phone_number'] }}"
        placeholder="{{ xe_trans($config->get('label')) }}"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
/>
