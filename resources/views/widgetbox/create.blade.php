@php
    /**
     * @var string|null $id
     */
@endphp

<form
        action="{{ route('widgetbox.store') }}"
        method="POST"
        data-submit="xe-ajax"
        data-callback="location.reload"
>
    @csrf
    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::createWidgetBox')])
    <div class="xe-modal-body">
        {{ uio('form', [
            'fields' => [
                'id' => [
                    '_type' => 'text',
                    'label' => xe_trans('xe::id'),
                ],
                'title' => [
                    '_type' => 'text',
                    'label' => xe_trans('xe::widgetBoxName'),
                ],
            ],
            'value' => [
                'id' => $id,
            ],
        ]) }}
    </div>
    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::save')])
</form>
