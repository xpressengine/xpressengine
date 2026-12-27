@php
    /**
     * @var string $privacy
     */
@endphp

@include('common._modalHeader', ['modalTitle' => xe_trans('xe::sitePrivacyPolicy')])

<div class="xe-modal-body">
    <p>
        {!! $privacy !!}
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
