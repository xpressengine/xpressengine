@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     num: string
     * } $key
     *
     * @var array{
     *     num: mixed
     * } $data
     */

    $fieldLabel = xe_trans($config->get('label'));
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key['num'] }}"
        @class(['xe-form-control form-control __xe_df __xe_df_number __xe_df_number_'.e($config->get('id'))])
        value="{{ $data['num'] }}"
        placeholder="{{ $fieldLabel }}"
        data-valid-name="{{ $fieldLabel }}"
/>
