<div class="input-group">
    <label>
        {{ xe_trans('xe::plugin') }}
    </label>
    <select name="plugin" class="form-control">
        @foreach ($plugins as $plugin)
            <option value="{{ $plugin->getId() }}">
                {{ $plugin->getTitle() }}
            </option>
        @endforeach
    </select>
    <p class="help-block">
        {{ xe_trans('xe::selectPluginWillLocated', ['name' => $componentLabel]) }}
    </p>
</div>
<div class="input-group">
    <label>
        {{ $componentLabel }} {{ xe_trans('xe::name') }}
    </label>
    <input
            type="text"
            class="form-control"
            name="name"
            placeholder="my_{{ $componentType }}"
    />
    <p class="help-block"></p>
</div>
