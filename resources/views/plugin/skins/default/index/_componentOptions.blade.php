<div
        class="xe-lypop-plugin-check version __xe_opt-box"
        style="display: none;"
>

    <div class="input-group">
        <label>
            ID
        </label>
        <input
                type="text"
                class="form-control"
                name="id"
                placeholder="ex) {{ 'plugin@'.$componentType }}"
        />
        <p class="help-block"></p>
    </div>
    <div class="input-group">
        <label>
            {{ xe_trans('xe::path') }}
        </label>
        <input
                type="text"
                class="form-control"
                name="path"
                placeholder="ex) {{ $componentClass }}/My{{ $componentClass }}"
        />
        <p class="help-block"></p>
    </div>
    <div class="input-group">
        <label>
            {{ xe_trans('xe::class') }} {{ xe_trans('xe::name') }}
        </label>
        <input
                type="text"
                class="form-control"
                name="class"
                placeholder="ex) My{{ $componentClass }}"
        />
        <p class="help-block"></p>
    </div>

</div>
