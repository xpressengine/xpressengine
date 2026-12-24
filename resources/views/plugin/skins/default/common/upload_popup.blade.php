@php
    /**
     * @var string $typeName
     */
@endphp

<form
        action="{{ route('settings.plugins.manage.upload') }}"
        method="post"
        enctype="multipart/form-data"
>
    @csrf

    <div class="xe-modal-header">
        <button
                type="button"
                class="btn-close"
                data-dismiss="xe-modal"
                aria-label="{{ xe_trans('xe::close') }}"
        >
            <i class="xi-close" aria-hidden="true"></i>
        </button>

        <strong class="xe-modal-title">
            {{ $typeName }} {{ xe_trans('xe::upload') }}
        </strong>
    </div>

    <div class="xe-modal-body">
        <input type="file" name="plugin">
    </div>

    <div class="xe-modal-footer">
        <button
                type="button"
                class="xe-btn xe-btn-secondary"
                data-dismiss="xe-modal"
        >
            {{ xe_trans('xe::cancel') }}
        </button>

        <button type="submit" class="xe-btn xe-btn-primary">
            {{ xe_trans('xe::upload') }}
        </button>
    </div>
</form>
