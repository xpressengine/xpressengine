@php
    /**
     * @var iterable<\Xpressengine\Menu\Models\MenuItem> $items
     */
    /**
     * @var \Xpressengine\Menu\Models\MenuItem $item
     */
    /**
     * @var int $maxDepth
     */
    /**
     * @var mixed $parent
     */
    /**
     * @var int $i
     */
@endphp

@foreach ($items as $item)
    @if ($item->getDepth() < $maxDepth)
        {{-- blade-formatter-disable --}}<option value="{{ $item->getKey() }}" @selected($parent == $item->getKey())>
            @for($i = 0; $i <= $item->getDepth(); $i++){{ '-' }}@endfor {{ $item->title }}
        </option>{{-- blade-formatter-enable --}}
        @if ($item->hasChild())
            @include('menu.partial.itemOption', [
                'items' => $item->getChildren(),
                'maxDepth' => $maxDepth,
            ])
        @endif
    @endif
@endforeach
