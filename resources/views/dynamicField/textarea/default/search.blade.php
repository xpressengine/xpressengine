@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     text: string
     * } $key
     *
     * @var array{
     *     text: mixed
     * } $data
     */

    $fieldLabel = xe_trans($config->get('label'));
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['text'] }}"
        @class(['xe-form-control form-control __xe_df __xe_df_textarea __xe_df_textarea_'.e($config->get('id'))])
        value="{{ $data['text'] }}"
        placeholder="{{ $fieldLabel }}"
        data-valid-name="{{ $fieldLabel }}"
/>
