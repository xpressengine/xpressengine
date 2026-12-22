<input
    type="text"
    name="skinDescription"
    placeholder="skin description"
    class="form-control"
    value="{{ $config != null ? $config->get('skinDescription') : '' }}"
/>
