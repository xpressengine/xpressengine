@php
    $fieldId = $config->get('id');
    $postcodeId = 'postcode-' . Illuminate\Support\Str::uuid();
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label class="xu-form-group__label __xe_df __xe_df_address __xe_df_address_{{ $fieldId }}">
        {{ xe_trans($config->get('label')) }}

        @if ($fieldDisabled)
            @include('dynamic-field.user-activate-link')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>{{ $config->get('skinDescription') }}</small>
    @endif
    <div class="xe-form-inline">
        <input
            type="text"
            name="{{ $key['postcode'] }}"
            data-postcode-value
            placeholder="{{ xe_trans('xe::postCode') }}"
            readonly="readonly"
            class="xe-form-control"
            value="{{ $data['postcode'] }}"
            data-valid-name="{{ xe_trans('xe::postCode') }}"
            @disabled($fieldDisabled)
        >
        <input
            type="button"
            class="xe-btn xe-btn-default"
            data-xe-postcode="open"
            data-field-id="{{ $fieldId }}"
            aria-controls="{{ $postcodeId }}"
            value="{{ xe_trans('xe::findPostCode') }}"
            @disabled($fieldDisabled)
        ><br>
    </div>
    <div
        id="{{ $postcodeId }}"
        data-postcode-panel
        style="display:none;border:1px solid;width:500px;max-width:100%;height:300px;margin:5px 0;position:relative"
    >
        <button
            type="button"
            class="xe-btn xe-btn-default"
            data-xe-postcode="close"
            data-field-id="{{ $fieldId }}"
            style="position:absolute;right:0;top:0;z-index:1"
            aria-label="{{ xe_trans('xe::fold') }}"
        ><i class="xi-close" aria-hidden="true"></i></button>
    </div>
    <div class="xe-form-inline">
        <input
            type="text"
            name="{{ $key['address1'] }}"
            data-postcode-address
            class="xe-form-control"
            placeholder="{{ xe_trans('xe::address') }}"
            readonly="readonly"
            value="{{ $data['address1'] }}"
            @disabled($fieldDisabled)
        >
        <input
            type="text"
            name="{{ $key['address2'] }}"
            class="xe-form-control"
            placeholder="{{ xe_trans('xe::detailedAddress') }}"
            value="{{ $data['address2'] }}"
            data-valid-name="{{ xe_trans('xe::detailedAddress') }}"
            @disabled($fieldDisabled)
        >
    </div>
</div>
