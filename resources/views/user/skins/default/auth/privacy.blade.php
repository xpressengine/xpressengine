@php
    /**
     * @var string $privacy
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
        {{ xe_trans('xe::sitePrivacyPolicy') }}
    </strong>
</div>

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
