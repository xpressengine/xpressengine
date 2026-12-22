@php
    /**
     * @var \Xpressengine\Config\ConfigEntity|null $config
     */
@endphp

<input
        type="text"
        name="skinDescription"
        placeholder="skin description"
        class="form-control"
        value="{{ $config != null ? $config->get('skinDescription') : '' }}"
/>
