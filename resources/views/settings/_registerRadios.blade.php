@php
    $selected = $config->get($fieldName);
@endphp

@foreach ($choices as $value => $label)
    <div>
        <label class="xu-label-checkradio">
            <input
                    type="radio"
                    name="{{ $fieldName }}"
                    value="{{ $value }}"
                    @checked($selected == $value)
            >
            <span class="xu-label-checkradio__helper"></span>
            <span class="xu-label-checkradio__text">
                {{ xe_trans($label) }}
            </span>
        </label>
    </div>
@endforeach
