{{-- deprecated since 3.0.8 instead use new_default.blade.php --}}

@include('user.skins.default.auth.register.forms._email')

@include('user.skins.default.auth.register.forms._textField', [
    'fieldName' => 'display_name',
    'fieldId' => 'f-name',
    'fieldLabel' => xe_trans('xe::name'),
    'placeholder' => xe_trans('xe::enterName'),
])

@include('user.skins.default.auth.register.forms._password')
