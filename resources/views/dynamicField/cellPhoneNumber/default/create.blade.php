@php
    $oldValue = old($key['cell_phone_number']);
@endphp

@include('dynamicField.cellPhoneNumber.default._form', [
    'fieldValue' => is_string($oldValue) ? $oldValue : '',
    'editing' => false,
])
