@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     num: string
     * } $key
     */
    /**
     * @var array{
     *     num: mixed
     * } $data
     */
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['num'] }}"
        class="xe-form-control form-control __xe_df __xe_df_number __xe_df_number_{{ $config->get('id') }}"
        value="{{ $data['num'] }}"
        placeholder="{{ xe_trans($config->get('label')) }}"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
/>
