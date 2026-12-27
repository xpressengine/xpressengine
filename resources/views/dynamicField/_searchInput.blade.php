@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var array<string, string> $key
     * @var array<string, mixed> $data
     * @var string $column
     * @var string $fieldType
     * @var string|null $inputClasses
     * @var bool $withValidationName
     */
    $fieldLabel = xe_trans($config->get('label'));
    $inputClasses ??= "xe-form-control form-control __xe_df __xe_df_{$fieldType}";
@endphp

{{-- @deprecated .form-control --}}
<input
        name="{{ $key[$column] }}"
        class="{{ $inputClasses }} __xe_df_{{ $fieldType }}_{{ $config->get('id') }}"
        value="{{ $data[$column] }}"
        placeholder="{{ $fieldLabel }}"
        @if ($withValidationName ?? true)
            data-valid-name="{{ $fieldLabel }}"
        @endif
/>
