@php
    use Illuminate\Support\Facades\Request;

    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
    /**
     * @var array{
     *     postcode: string,
     *     address1: string,
     *     address2: string
     * } $key
     */
@endphp


<input
        type="text"
        name="{{ $key['address1'] }}"
        value="{{ Request::input($key['address1']) }}"
        placeholder="{{ xe_trans('xe::address') }}"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
/>
