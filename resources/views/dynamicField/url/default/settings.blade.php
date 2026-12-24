@php
    /**
     * @var \Xpressengine\Config\ConfigEntity|null $config
     */
@endphp

<div>
    <label class="__xe_df">
        Skin Description
    </label>
    <input
            type="text"
            name="skinDescription"
            placeholder="skin description"
            class="form-control"
            value="{{ $config != null ? $config->get('skinDescription') : '' }}"
    />
</div>

<div style="margin-top: 10px">
    <label class="__xe_df">
        Href Activate
    </label>
    <select name="skinHrefActivate" class="form-control">
        <option
                value="off"
                @selected($config !== null && $config->get('skinHrefActivate') == 'off')
        >
            off
        </option>

        <option
                value="on"
                @selected($config !== null && $config->get('skinHrefActivate') == 'on')
        >
            on
        </option>
    </select>
</div>

<div style="margin-top: 10px">
    <label class="__xe_df">
        Href Target
    </label>
    <select name="skinHrefTarget" class="form-control">
        <option
                value="_self"
                @selected($config !== null && $config->get('skinHrefTarget') == '_self')
        >
            _self
        </option>

        <option
                value="_blank"
                @selected($config !== null && $config->get('skinHrefTarget') == '_blank')
        >
            _blank
        </option>
    </select>
</div>
