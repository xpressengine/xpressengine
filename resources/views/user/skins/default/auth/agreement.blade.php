@php
    /**
     * @var string $agreement
     */
@endphp

@include('common._modalHeader', ['modalTitle' => xe_trans('xe::siteTermsUse')])

<div class="xe-modal-body">
    <p>
        {!! $agreement !!}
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
