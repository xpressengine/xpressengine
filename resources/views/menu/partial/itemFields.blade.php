@php
    /**
     * @var array<string, string> $oldItemImages
     * @var \Xpressengine\Menu\Models\MenuItem|null $editingItem
     */
    $itemTarget = old('itemTarget', $editingItem?->target ?? '_self');

    $targetOptions = [
        '_self' => 'xe::itemTargetOption_sameFrame',
        '_blank' => 'xe::itemTargetOption_newWindow',
        '_parent' => 'xe::itemTargetOption_parentFrame',
        '_top' => 'xe::itemTargetOption_topFrame',
    ];

    $imageFields = [
        'PC' => [
            'basicImage' => 'xe::default',
            'hoverImage' => 'xe::hover',
            'selectedImage' => 'xe::selected',
        ],
        'Mobile' => [
            'mBasicImage' => 'xe::default',
            'mHoverImage' => 'xe::hover',
            'mSelectedImage' => 'xe::selected',
        ],
    ];
@endphp

<div class="form-group">
    <label for="item-target">
        {{ xe_trans('xe::link') }} {{ xe_trans('xe::option') }}<br>
        <small>{{ xe_trans('xe::itemTargetDescription') }}</small>
    </label>

    <select id="item-target" name="itemTarget" class="form-control">
        @foreach ($targetOptions as $target => $label)
            <option value="{{ $target }}" @selected($itemTarget === $target)>
                {{ xe_trans($label) }}
            </option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label>
        {{ xe_trans('xe::menuImage') }}<br>
        <small>
            {{ xe_trans('xe::menuImageSpecDescription') }}
        </small>
    </label>

    {!! uio('uiobject/xpressengine@formImage', [
        'name' => 'menuImage',
        'image' => !empty($oldItemImages['menuImage']) ? null : $editingItem?->menuImage,
        'value' => $oldItemImages['menuImage'] ?? null,
        'keepValue' => true,
        'classic' => true,
    ]) !!}
</div>

<div class="form-group">
    <label>
        {{ xe_trans('xe::menu') }} {{ xe_trans('xe::image') }}

        <small>
            {{ xe_trans('xe::menuImageDescription') }}
        </small>
    </label>

    <div class="well">
        @foreach ($imageFields as $device => $fields)
            <div class="row">
                @foreach ($fields as $name => $label)
                    <div class="col-sm-4">
                        <label>{{ $device }} - {{ xe_trans($label) }}</label>

                        {!! uio('uiobject/xpressengine@formImage', [
                            'name' => $name,
                            'image' => !empty($oldItemImages[$name]) ? null : $editingItem?->{$name},
                            'value' => $oldItemImages[$name] ?? null,
                            'keepValue' => true,
                            'classic' => true,
                        ]) !!}
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
