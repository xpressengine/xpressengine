@php
    use Illuminate\Contracts\Pagination\LengthAwarePaginator;

    /**
     * @var LengthAwarePaginator $paginator
     * @var int $i
     */
@endphp

@if ($paginator->hasPages())
    <nav
            class="plugin-pagination"
            role="navigation"
            aria-label="{{ xe_trans('xe::paginationLabel') }}"
    >
        <ul class="pagination">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-label="{{ xe_trans('xe::prev') }}">
                        <i class="xi-angle-left"></i>
                        <span class="sr-only">{{ xe_trans('xe::prev') }}</span>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a
                            class="page-link"
                            href="{{ $paginator->previousPageUrl() }}"
                            rel="prev"
                            aria-label="{{ xe_trans('xe::prev') }}"
                    >
                        <i class="xi-angle-left"></i>
                        <span class="sr-only">{{ xe_trans('xe::prev') }}</span>
                    </a>
                </li>
            @endif

            @if ($paginator->currentPage() > 3)
                <li class="page-item hidden-xs">
                    <a
                            class="page-link"
                            href="{{ $paginator->url(1) }}"
                    >
                        1
                    </a>
                </li>
            @endif

            @if ($paginator->currentPage() > 4)
                <li class="page-item disabled" aria-hidden="true">
                    <span class="page-link">…</span>
                </li>
            @endif

            @for ($i = max(1, $paginator->currentPage() - 2); $i <= min($paginator->lastPage(), $paginator->currentPage() + 2); $i++)
                @if ($i == $paginator->currentPage())
                    <li class="page-item active" aria-current="page">
                        <span class="page-link">{{ $i }}</span>
                    </li>
                @else
                    <li class="page-item">
                        <a
                                class="page-link"
                                href="{{ $paginator->url($i) }}"
                                aria-label="{{ xe_trans('xe::pageCount') }} {{ $i }}"
                        >
                            {{ $i }}
                        </a>
                    </li>
                @endif
            @endfor
            @if ($paginator->currentPage() < $paginator->lastPage() - 3)
                <li class="page-item disabled" aria-hidden="true">
                    <span class="page-link">…</span>
                </li>
            @endif

            @if ($paginator->currentPage() < $paginator->lastPage() - 2)
                <li class="page-item hidden-xs">
                    <a
                            class="page-link"
                            href="{{ $paginator->url($paginator->lastPage()) }}"
                    >
                        {{ $paginator->lastPage() }}
                    </a>
                </li>
            @endif

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a
                            class="page-link"
                            href="{{ $paginator->nextPageUrl() }}"
                            rel="next"
                            aria-label="{{ xe_trans('xe::next') }}"
                    >
                        <i class="xi-angle-right"></i>
                        <span class="sr-only">{{ xe_trans('xe::next') }}</span>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-label="{{ xe_trans('xe::next') }}">
                        <i class="xi-angle-right"></i>
                        <span class="sr-only">{{ xe_trans('xe::next') }}</span>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
