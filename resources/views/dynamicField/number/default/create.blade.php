@php
    $oldValue = old($key['num']);
@endphp

@include('dynamicField.number.default._form', [
    'fieldValue' => is_numeric($oldValue) ? $oldValue : '',
])
