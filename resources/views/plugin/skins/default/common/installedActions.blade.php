<div class="pull-left">
    <div class="btn-group">
        <button
                class="btn btn-default __xe_check_all"
                type="button"
                aria-label="{{ xe_trans('xe::selectAll') }}"
        >
            {{ xe_trans('xe::selectAll') }}
        </button>
    </div>

    <div class="btn-group __xe_control_btn">
        <button
                type="button"
                data-url="{{ route('settings.plugins.manage.activate') }}"
                class="btn btn-default on __xe_activate_plugin"
                disabled
        >
            <span>{{ xe_trans('xe::activate') }}</span>
        </button>

        <button
                type="button"
                data-url="{{ route('settings.plugins.manage.deactivate') }}"
                class="btn btn-default on __xe_deactivate_plugin"
                disabled
        >
            <span>{{ xe_trans('xe::deactivate') }}</span>
        </button>

        <button
                type="button"
                data-url="{{ route('settings.plugins.manage.delete') }}"
                class="btn btn-default on __xe_remove_plugin"
                disabled
        >
            <span>{{ xe_trans('xe::delete') }}</span>
        </button>
    </div>
</div>
