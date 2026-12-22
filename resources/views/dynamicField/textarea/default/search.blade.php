@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     text: string
     * } $key
     */
    /**
     * @var array{
     *     text: mixed
     * } $data
     */
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['text'] }}"
        class="xe-form-control form-control __xe_df __xe_df_textarea __xe_df_textarea_{{ $config->get('id') }}"
        value="{{ $data['text'] }}"
        placeholder="{{ xe_trans($config->get('label')) }}"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
/>
