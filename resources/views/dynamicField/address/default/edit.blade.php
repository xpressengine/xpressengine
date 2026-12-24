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
     * } $data
     *
     * @var mixed $fieldId
     */

    $fieldId = $config->get('id');
    /**
     * @var string $postcodeId
     */
    $postcodeId = 'postcode-' . Str::uuid();
    /**
     * @var bool $fieldDisabled
     */
    $fieldDisabled = !$config->get('use', false);
@endphp

<div class="xe-form-group xe-dynamicField xe-df-address" data-field-id="{{ $fieldId }}">
    <label @class(['xu-form-group__label __xe_df __xe_df_address __xe_df_address_'.e($fieldId)])>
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

    <div class="xe-df-address__row xe-df-address__row--postcode">
        <input
                type="text"
                name="{{ $key['postcode'] }}"
                data-postcode-value
                placeholder="{{ xe_trans('xe::postCode') }}"
                readonly="readonly"
                class="xe-form-control xe-df-address__postcode"
                value="{{ $data['postcode'] }}"
                data-valid-name="{{ xe_trans('xe::postCode') }}"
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
                data-valid-name="{{ xe_trans($config->get('label')) }}"
                class="xe-form-control xe-df-address__address1"
                placeholder="{{ xe_trans('xe::address') }}"
                readonly="readonly"
                value="{{ $data['address1'] }}"
                @disabled($fieldDisabled)
        />
    </div>
    <div class="xe-df-address__row">
        <input
                type="text"
                name="{{ $key['address2'] }}"
                data-postcode-detail
                class="xe-form-control xe-df-address__address2"
                placeholder="{{ xe_trans('xe::detailedAddress') }}"
                value="{{ $data['address2'] }}"
                data-valid-name="{{ xe_trans('xe::detailedAddress') }}"
                @disabled($fieldDisabled)
        />
    </div>
</div>
