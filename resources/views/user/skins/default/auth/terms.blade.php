@php
    /**
     * @var \Xpressengine\User\Models\Term $term
     */
@endphp

@include('common._modalHeader', ['modalTitle' => xe_trans($term->title)])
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
