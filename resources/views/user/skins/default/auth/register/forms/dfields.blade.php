@php
    /**
     * @var \Illuminate\Support\Collection<array-key, \Xpressengine\DynamicField\AbstractType> $fields
     */
    /**
     * @var \Xpressengine\DynamicField\AbstractType $field
     */
@endphp

@if (count($fields) > 0)
    @php
        /**
         * @var array<string, mixed> $fieldInput
         */
        $fieldInput = request()->all();
    @endphp
    @foreach ($fields as $field)
        <div class="control-group xu-form-group xu-form-group--large">
            {!! $field->getSkin()->create($fieldInput) !!}
        </div>
    @endforeach
@endif
