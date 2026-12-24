@php
    /**
     * @var array<string, \Xpressengine\Skin\SkinEntity> $skins
     * @var \Xpressengine\Skin\SkinEntity|null $skin
     * @var string $widget
     * @var mixed $code
     * @var string $id
     * @var \Xpressengine\Skin\SkinEntity $entity
     * @var mixed $screenshot
     * @var string|null $selectedSkinId
     */
@endphp

<div class="form-group">
    <label for="selectWidget">
        {{ xe_trans('xe::selectWidgetSkin') }}
    </label>

    @unless (count($skins))
        <p class="text-danger">
            {{ xe_trans('xe::alertNoWidgetSkins') }}
        </p>
    @else
        @foreach ($skins as $id => $entity)
            @if ($screenshot = $entity->getScreenshot())
                <img src="{{ $screenshot }}" alt="{{ $entity->getTitle() }}"/>
            @endif
        @endforeach

        @php
            $selectedSkinId = isset($skin) ? $skin->getId() : null;
        @endphp

        <select
                class="form-control __xe_select_widgetskin"
                id="selectWidget"
                name="widget_skin"
        >
            <option value="select-skin">
                {{ xe_trans('xe::choose') }}
            </option>
            @foreach ($skins as $id => $entity)
                <option
                        @selected($selectedSkinId === $id)
                        value="{{ $id }}"
                        data-url="{{ route('settings.widget.form', [
                        'widget' => $widget,
                        'skin' => $id,
                        'code' => $code,
                        ]) }}"
                >
                    {{ $entity->getTitle() }}
                </option>
            @endforeach
        </select>
    @endunless
</div>
