@php
    $fieldValues = [];

    foreach (['postcode', 'address1', 'address2'] as $column) {
        $value = old($key[$column]);
        $fieldValues[$column] = is_string($value) ? $value : '';
    }
@endphp

@include('dynamicField.address.default._form', [
    'editing' => false,
    'fieldValues' => $fieldValues,
])
