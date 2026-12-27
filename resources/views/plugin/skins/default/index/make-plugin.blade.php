<form
        action="{{ route('settings.plugins.manage.make.plugin') }}"
        method="post"
>
    @csrf
    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::plugin').' '.xe_trans('xe::create')])

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">

            <div class="input-group">
                <label>
                    {{ xe_trans('xe::plugin') }} {{ xe_trans('xe::name') }}
                </label>
                <input
                        type="text"
                        class="form-control"
                        name="name"
                        placeholder="ex) my_plugin"
                />
                <p class="help-block"></p>
            </div>
            <div class="input-group">
                <label>
                    {{ xe_trans('xe::vendor') }} {{ xe_trans('xe::name') }}
                </label>
                <input
                        type="text"
                        class="form-control"
                        name="vendor"
                        placeholder="ex) my_name"
                />
                <p class="help-block"></p>
            </div>

            @include('common._modalOptionsToggle')
            <div
                    class="xe-lypop-plugin-check version __xe_opt-box"
                    style="display: none;"
            >

                <div class="input-group">
                    <label>
                        {{ xe_trans('xe::namespace') }}
                    </label>
                    <input
                            type="text"
                            class="form-control"
                            name="namespace"
                            placeholder="ex) MyName\XePlugin\PluginName"
                    />
                    <p class="help-block"></p>
                </div>
                <div class="input-group">
                    <label>
                        {{ xe_trans('xe::plugin') }} {{ xe_trans('xe::title') }}
                    </label>
                    <input
                            type="text"
                            class="form-control"
                            name="title"
                    />
                    <p class="help-block"></p>
                </div>

            </div>
        </div>
    </div>
    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::create')])
</form>

@include('common._modalOptionsScript')
