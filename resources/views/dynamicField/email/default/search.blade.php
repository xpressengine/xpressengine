@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     email: string
     * } $key
     */
    /**
     * @var array{
     *     email: mixed
     * } $data
     */
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['email'] }}"
        class="xe-form-control form-control __xe_df __xe_df_email __xe_df_email_{{ $config->get('id') }}"
        value="{{ $data['email'] }}"
        placeholder="{{ xe_trans($config->get('label')) }}"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
/>
