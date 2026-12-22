@if (count($fields) > 0)
    @php
        $fieldInput = request()->all();
    @endphp
    @foreach ($fields as $field)
        <div class="control-group xu-form-group xu-form-group--large">
            {!! $field->getSkin()->create($fieldInput) !!}
        </div>
    @endforeach
@endif
