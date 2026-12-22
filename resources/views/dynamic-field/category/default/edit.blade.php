@php
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
        class="xu-form-group__label __xe_df __xe_df_category __xe_df_category_{{ $config->get('id') }}"
    >
        {{ xe_trans($config->get('label')) }}

        @if ($fieldDisabled)
            @include('dynamic-field.user-activate-link')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>{{ $config->get('skinDescription') }}</small>
    @endif

    <select
        name="{{ $config->get('id') . '_item_id' }}"
        class="xe-form-control"
        data-valid-name="{{ xe_trans($config->get('label')) }}"
        @disabled($fieldDisabled)
    >
        <option
            value=""
            @selected(empty($data['item_id']))
            @disabled($fieldDisabled)
        >{{ xe_trans($config->get('label')) }}</option>

        @foreach ($data['items'] as $item)
            <option
                value="{{ $item['value'] }}"
                @selected($data['item_id'] == $item['value'])
                @disabled($fieldDisabled)
            >{{ xe_trans($item['text']) }}</option>
        @endforeach
    </select>
</div>
