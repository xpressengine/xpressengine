@php
    $options = [
        'use' => ['xe::use', 'xe::dynamicFieldUseDescription'],
        'required' => ['xe::inputRequired', 'xe::dynamicFieldRequiredDescription'],
        'searchable' => ['xe::searchable', 'xe::dynamicFieldSearchableDescription'],
    ];
@endphp

@foreach ($options as $name => [$label, $description])
    <div class="checkbox mg-reset mg-bottom">
        <label>
            <input
                    type="checkbox"
                    class="__xe_checkbox-config"
                    data-name="{{ $name }}"
                    checked
            >
            {{ xe_trans($label) }}
        </label>
        <small>{{ xe_trans($description) }}</small>
    </div>
@endforeach
