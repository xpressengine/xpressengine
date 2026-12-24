@php
    /**
     * @var \Xpressengine\User\Models\Term $term
     */
@endphp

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
        {{ xe_trans($term->title) }}
    </strong>
</div>
<div class="xe-modal-body">
    <p>
        {!! xe_trans($term->content) !!}
    </p>
</div>
<div class="xe-modal-footer">
    <button
            type="button"
            class="xe-btn xe-btn-secondary"
            data-dismiss="xe-modal"
    >
        {{ xe_trans('xe::confirm') }}
    </button>
</div>
