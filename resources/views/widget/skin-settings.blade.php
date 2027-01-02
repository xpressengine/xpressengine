@isset($skin)
    <input
            type="hidden"
            name="@skin-id"
            value="{{ $skin->getId() }}"
    />
@endisset
@isset($skinForm)
    <p>
        {{ xe_trans('xe::skinSettings') }}
    </p>
    <hr>
    <div id="skinForm">
        {!! $skinForm !!}
    </div>
@endisset
