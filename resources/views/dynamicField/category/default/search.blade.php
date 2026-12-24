@php
    use Illuminate\Support\Facades\Request;

    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     item_id: mixed,
     *     items: list<array{
     *         value: int|string,
     *         text: string|null
     *     }>
     * } $data
     */

    $fieldLabel = xe_trans($config->get('label'));
@endphp

{{-- @deprecated .form-control --}}
<select
        name="{{ $config->get('id') . '_item_id' }}"
        class="form-control xe-form-control"
        data-valid-name="{{ $fieldLabel }}"
>
    <option value="">
        Select {{ $fieldLabel }}
    </option>

    @foreach ($data['items'] as $item)
        @php
            /**
             * @var array{
             *     value: int|string,
             *     text: string|null
             * } $item
             */
        @endphp

        <option
                value="{{ $item['value'] }}"
                @selected(Request::input($config->get('id') . '_item_id') == $item['value'])
        >
            {{ xe_trans($item['text']) }}
        </option>
    @endforeach
</select>
