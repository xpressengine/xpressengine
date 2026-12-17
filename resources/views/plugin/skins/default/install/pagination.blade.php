@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $firstVisible = max(1, $currentPage - 2);
        $lastVisible = min($lastPage, $currentPage + 2);
    @endphp
    <ul class="pagination">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <li class="disabled"><span>«</span></li>
        @else
            <li>
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">
                    «
                </a>
            </li>
        @endif

        @if ($firstVisible > 1)
            <li class="hidden-xs">
                <a href="{{ $paginator->url(1) }}">
                    1
                </a>
            </li>
        @endif
        @if ($firstVisible > 2)
            <li><span>...</span></li>
        @endif
        @for ($page = $firstVisible; $page <= $lastVisible; $page++)
            @if ($page == $currentPage)
                <li class="active"><span>{{ $page }}</span></li>
            @else
                <li><a href="{{ $paginator->url($page) }}">{{ $page }}</a></li>
            @endif
        @endfor
        @if ($lastVisible < $lastPage - 1)
            <li><span>...</span></li>
        @endif
        @if ($lastVisible < $lastPage)
            <li class="hidden-xs"><a href="{{ $paginator->url($lastPage) }}">{{ $lastPage }}</a>
            </li>
        @endif

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <li>
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">
                    »
                </a>
            </li>
        @else
            <li class="disabled"><span>»</span></li>
        @endif
    </ul>
@endif
