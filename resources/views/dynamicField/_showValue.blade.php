@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var string $fieldType
     * @var mixed $fieldValue
     */
    $classes = "__xe_df __xe_df_{$fieldType} __xe_df_{$fieldType}_".$config->get('id');
@endphp

<div class="xe-form-group xe-dynamicField">
    <label class="{{ $classes }}">
        {{ xe_trans($config->get('label')) }}
    </label>
    <span class="{{ $classes }}">
        {{ $fieldValue }}
    </span>
</div>
