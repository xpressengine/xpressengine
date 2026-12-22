@use('Illuminate\Support\Facades\Request')

<input
    type="text"
    name="{{ $key['address1'] }}"
    value="{{ Request::get($key['address1']) }}"
    placeholder="{{ xe_trans('xe::address') }}"
    data-valid-name="{{ xe_trans($config->get('label')) }}"
>
