@php
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField">
    <label
        class="xu-form-group__label __xe_df __xe_df_address __xe_df_address_{{ $config->get('id') }}"
    >
        <span>{{ xe_trans($config->get('label')) }}</span>

        @if ($fieldDisabled)
            @include('dynamic-field.user-activate-link')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>{{ $config->get('skinDescription') }}</small>
    @endif
    @php
        $oldPostcode = old($key['postcode']);
        $oldAddress1 = old($key['address1']);
        $oldAddress2 = old($key['address2']);
    @endphp
    <div class="xe-form-inline">
        <input
            type="text"
            name="{{ $key['postcode'] }}"
            placeholder="{{ xe_trans('xe::postCode') }}"
            readonly="readonly"
            class="xe-form-control xu-form-group__control"
            value="{{ is_string($oldPostcode) ? $oldPostcode : '' }}"
            @disabled($fieldDisabled)
            data-valid-name="{{ xe_trans('xe::postCode') }}"
        >
        <input
            type="button"
            class="xe-btn xe-btn-default"
            onclick="execDaumPostcode('{{ $config->get('id') }}')"
            value="{{ xe_trans('xe::findPostCode') }}"
            @disabled($fieldDisabled)
        ><br>
    </div>
    <div id="{{ $config->get('id') . '-daumPostcodeWrap' }}"
        style="display:none;border:1px solid;width:500px;height:300px;margin:5px 0;position:relative"
    >
        <img
            src="//i1.daumcdn.net/localimg/localimages/07/postcode/320/close.png"
            id="btnFoldWrap"
            style="cursor:pointer;position:absolute;right:0;top:-1px;z-index:1"
            onclick="foldDaumPostcode('{{ $config->get('id') }}')"
            alt="{{ xe_trans('xe::fold') }}"
        >
    </div>
    <div class="xe-form-inline">
        <input
            type="text"
            name="{{ $key['address1'] }}"
            class="xe-form-control xu-form-group__control"
            placeholder="{{ xe_trans('xe::address') }}"
            readonly="readonly"
            value="{{ is_string($oldAddress1) ? $oldAddress1 : '' }}"
            @disabled($fieldDisabled)
        >
        <input
            type="text"
            name="{{ $key['address2'] }}"
            class="xe-form-control xu-form-group__control"
            placeholder="{{ xe_trans('xe::detailedAddress') }}"
            value="{{ is_string($oldAddress2) ? $oldAddress2 : '' }}"
            @disabled($fieldDisabled)
            data-valid-name="{{ xe_trans('xe::detailedAddress') }}"
        >
    </div>
</div>
