<div class="step">
    <div class="form-group">
        <label for="">
            {{ xe_trans('xe::type') }}
        </label>

        <select
                name="typeId"
                class="form-control __xe_type_id"
        >
            <option value="">
                {{ xe_trans('xe::select') }}
            </option>

            @foreach ($fieldTypes as $fieldType)
                @php
                    /**
                     * @var \Xpressengine\DynamicField\AbstractType $fieldType
                     */
                @endphp

                <option value="{{ $fieldType::getId() }}">
                    {{ $fieldType->name() }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label for="">
            {{ xe_trans('xe::id') }}
        </label>

        <small>
            {{ xe_trans('xe::dynamicFieldIdDescription') }}
        </small>

        <input
                type="text"
                name="id"
                class="form-control"
        />
    </div>
</div>

<div class="step">
    @include('dynamicField._labels')

    <div class="form-group">
        <input type="hidden" name="use" value="true">
        <input type="hidden" name="required" value="true">
        <input type="hidden" name="sortable" value="true">
        <input type="hidden" name="searchable" value="true">

        @if ($allowProtection)
            <input type="hidden" name="protect" value="false">
        @endif

        @include('dynamicField._options')

        @if ($allowProtection)
            <div class="checkbox mg-reset mg-bottom">
                <label>
                    <input
                            type="checkbox"
                            class="__xe_checkbox-config"
                            data-name="protect"
                    />
                    삭제방지
                </label>
                <small>
                    삭제방지가 활성화 되어 있으면 삭제가 제한됩니다.
                </small>
            </div>
        @endif
    </div>

    <div class="form-group">
        <label for="">
            Skin
        </label>

        <select
                name="skinId"
                class="form-control __xe_skin_id"
                disabled="disabled"
        >
            <option value="">
                Select Type for getting skin options
            </option>
        </select>
    </div>
</div>
<div class="step __xe_additional_configure">
</div>
