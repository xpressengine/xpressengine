@php
    use Xpressengine\ToggleMenu\Enums\ToggleMenuActionType;
    use App\Facades\XeFrontend;

    /**
     * @var array<int, array{
     *     text: string,
     *     type: string,
     *     action: string,
     *     script: string|null,
     *     icon: string|null
     * }> $items
     *
     * @var array{
     *     text: string,
     *     type: string,
     *     action: string,
     *     script: string|null,
     *     icon: string|null
     * } $item
     */

@endphp

@foreach ($items as $item)
    @if ($item['script'] != null)
        @php
            XeFrontend::js($item['script'])->loadAsync();
        @endphp
    @endif

    @if ($item['type'] === ToggleMenuActionType::Link->value)
        <li>
            <a href="{{ $item['action'] }}">
                @if (!empty($item['icon']))
                    <i
                            @class([e($item['icon']).' xe-mr-[8px] xe-inline-block xe-w-[16px] xe-text-center'])
                            aria-hidden="true"
                    >
                    </i>
                @endif
                {{ $item['text'] }}
            </a>
        </li>
    @elseif ($item['type'] === ToggleMenuActionType::Exec->value)
        <li>
            <a
                    href="#"
                    onclick="{{ $item['action'] }}"
            >
                @if (!empty($item['icon']))
                    <i
                            @class([e($item['icon']).' xe-mr-[8px] xe-inline-block xe-w-[16px] xe-text-center'])
                            aria-hidden="true"
                    >
                    </i>
                @endif

                {{ $item['text'] }}
            </a>
        </li>
    @elseif ($item['type'] === ToggleMenuActionType::Raw->value)
        <li>
            {!! $item['action'] !!}
        </li>
    @endif
@endforeach
