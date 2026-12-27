@php
    $oldValue = old($fieldName);
@endphp

<div class="xu-form-group xu-form-group--large">
    <label class="xu-form-group__label" for="{{ $fieldId }}">
        {{ $fieldLabel }}
    </label>

    <div class="xu-form-group__box">
        <input
                type="text"
                id="{{ $fieldId }}"
                class="xe-form-control xu-form-group__control"
                placeholder="{{ $placeholder }}"
                name="{{ $fieldName }}"
                value="{{ is_string($oldValue) ? $oldValue : '' }}"
                required
                data-valid-name="{{ $fieldLabel }}"
        />
    </div>
</div>
