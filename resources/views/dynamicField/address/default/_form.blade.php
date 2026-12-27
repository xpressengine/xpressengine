@php
    use Illuminate\Support\Str;

    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     *
     * @var array{
     *     postcode: string,
     *     address1: string,
     *     address2: string
     * } $key
     *
     * @var array{
     *     postcode: mixed,
     *     address1: mixed,
     *     address2: mixed
     * } $fieldValues
     *
     * @var bool $editing
     */

    $fieldId = $config->get('id');
    $postcodeId = 'postcode-' . Str::uuid();
    $fieldDisabled = !$config->get('use', false);

    $fieldLabel = xe_trans($config->get('label'));
    $controlClass = $editing ? 'xe-form-control' : 'xe-form-control xu-form-group__control';
    $postcodeLabel = xe_trans('xe::postCode');
    $detailLabel = xe_trans('xe::detailedAddress');
@endphp

<div
        class="xe-form-group xe-dynamicField xe-df-address"
        data-field-id="{{ $fieldId }}"
>
    <label
            @class(['xu-form-group__label __xe_df __xe_df_address __xe_df_address_'.e($fieldId)])
    >
        @if ($editing)
            {{ $fieldLabel }}
        @else
            <span>{{ $fieldLabel }}</span>
        @endif

        @if ($fieldDisabled)
            @include('dynamicField.userActivateLink')
        @endif
    </label>

    @if ($config->get('skinDescription') !== '')
        <small>
            {{ $config->get('skinDescription') }}
        </small>
    @endif

    <div class="xe-df-address__row xe-df-address__row--postcode">
        <input
                type="text"
                name="{{ $key['postcode'] }}"
                data-postcode-value
                placeholder="{{ $postcodeLabel }}"
                readonly="readonly"
                class="{{ $controlClass }} xe-df-address__postcode"
                value="{{ $fieldValues['postcode'] }}"
                data-valid-name="{{ $postcodeLabel }}"
                @disabled($fieldDisabled)
        />
        <button
                type="button"
                class="xe-btn xe-btn-default xe-df-address__search"
                data-xe-postcode="open"
                data-field-id="{{ $fieldId }}"
                aria-controls="{{ $postcodeId }}"
                @disabled($fieldDisabled)
        >
            {{ xe_trans('xe::findPostCode') }}
        </button>
        <br>
    </div>

    <div
            id="{{ $postcodeId }}"
            data-postcode-panel
            class="xe-df-address__finder"
            style="display:none"
    >
        <button
                type="button"
                class="xe-btn xe-btn-default xe-df-address__finder-close"
                data-xe-postcode="close"
                data-field-id="{{ $fieldId }}"
                aria-label="{{ xe_trans('xe::fold') }}"
        >
            <i class="xi-close" aria-hidden="true"></i>
        </button>
    </div>

    <div class="xe-df-address__row">
        <input
                type="text"
                name="{{ $key['address1'] }}"
                data-postcode-address
                data-valid-name="{{ $fieldLabel }}"
                class="{{ $controlClass }} xe-df-address__address1"
                placeholder="{{ xe_trans('xe::address') }}"
                readonly="readonly"
                value="{{ $fieldValues['address1'] }}"
                @disabled($fieldDisabled)
        />
    </div>

    <div class="xe-df-address__row">
        <input
                type="text"
                name="{{ $key['address2'] }}"
                data-postcode-detail
                class="{{ $controlClass }} xe-df-address__address2"
                placeholder="{{ $detailLabel }}"
                value="{{ $fieldValues['address2'] }}"
                data-valid-name="{{ $detailLabel }}"
                @disabled($fieldDisabled)
        />
    </div>
</div>
