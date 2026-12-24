@php
    /**
     * @var \Xpressengine\Config\ConfigEntity|null $config
     */
@endphp

<div>
    @include('dynamicField._skinDescription')
</div>

<div style="margin-top: 10px;">
    <input
            type="number"
            min="1"
            name="skinRows"
            placeholder="skin textarea rows attribute"
            class="form-control"
            value="{{ $config != null ? $config->get('skinRows') : '' }}"
    />
</div>

<div style="margin-top: 10px;">
    <input
            type="number"
            min="1"
            name="skinCols"
            placeholder="skin textarea cols attribute"
            class="form-control"
            value="{{ $config != null ? $config->get('skinCols') : '' }}"
    />
</div>
