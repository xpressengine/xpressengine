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
@endphp

<div class="xe-form-group xe-dynamicField">
    @foreach ($data['items'] as $item)
        @php
            /**
             * @var array{
             *     value: int|string,
             *     text: string|null
             * } $item
             */
        @endphp

        <label class="xe-label">
            <input
                    type="radio"
                    name="{{ $config->get('id') . '_item_id' }}"
                    value="{{ $item['value'] }}"
                    @checked(Request::input($config->get('id') . '_item_id') == $item['value'])
            />
            <span class="xe-input-helper"></span>
            <span class="xe-label-text">
                {{ xe_trans($item['text']) }}
            </span>
        </label>
    @endforeach
</div>
