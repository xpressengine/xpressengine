@php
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

    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
            @class(['__xe_df __xe_df_category __xe_df_category_'.e($config->get('id'))])
    >
        {{ xe_trans($config->get('label')) }}

        @if ($fieldDisabled)
            @include('dynamicField.userActivateLink')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>
            {{ $config->get('skinDescription') }}
        </small>
    @endif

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
                    @checked($data['item_id'] == $item['value'])
                    @disabled($fieldDisabled)
            />

            <span class="xe-input-helper"></span>
            <span class="xe-label-text">
                {{ xe_trans($item['text']) }}
            </span>
        </label>
    @endforeach
</div>
