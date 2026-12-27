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

    @include('common._modalHeader', ['modalTitle' => $typeName.' '.xe_trans('xe::upload')])

    <div class="xe-modal-body">
        <input type="file" name="plugin">
    </div>

    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::upload')])
</form>
