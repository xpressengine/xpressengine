@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     email: string
     * } $key
     *
     * @var array{
     *     email: mixed
     * } $data
     */

    $fieldLabel = xe_trans($config->get('label'));
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['email'] }}"
        @class(['xe-form-control form-control __xe_df __xe_df_email __xe_df_email_'.e($config->get('id'))])
        value="{{ $data['email'] }}"
        placeholder="{{ $fieldLabel }}"
        data-valid-name="{{ $fieldLabel }}"
/>
