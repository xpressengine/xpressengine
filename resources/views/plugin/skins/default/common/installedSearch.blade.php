@php
    $query = request()->query('query');
    $query = is_string($query) ? $query : '';
    $searchLabel = xe_trans('xe::search');
@endphp

<div class="search-input-group">
    <input
            type="text"
            class="form-control"
            placeholder="{{ xe_trans('xe::enterKeyword') }}"
            name="query"
            value="{{ $query }}"
            aria-label="{{ $searchLabel }}"
    >

    @if (filled($query))
        <a
                class="btn-link"
                href="{{ request()->fullUrlWithQuery(['query' => null]) }}"
                style="right: 11px; height: 26px"
                aria-label="{{ $searchLabel }} {{ xe_trans('xe::delete') }}"
        >
            <i class="xi-close"></i>

            <span class="sr-only">
                {{ $searchLabel }}
            </span>
        </a>
    @endif
</div>

<span class="input-group-btn">
    <button
            type="submit"
            class="btn btn-default"
            aria-label="{{ $searchLabel }}"
    >
        <i class="xi-search"></i>
    </button>
</span>
