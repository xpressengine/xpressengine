@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     url: string
     * } $key
     */
    /**
     * @var array{
     *     url: mixed
     * } $data
     */
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['url'] }}"
        class="xe-form-control form-control __xe_df __xe_df_url __xe_df_url_{{ $config->get('id') }}"
        value="{{ $data['url'] }}"
        placeholder="{{ xe_trans($config->get('label')) }}"
/>
