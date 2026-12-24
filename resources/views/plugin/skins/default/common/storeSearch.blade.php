@php
    $searchTypes = [
        'query' => xe_trans('xe::keyword'),
        'authors' => xe_trans('xe::creatorName'),
        'tags' => xe_trans('xe::tag'),
    ];
    $searchType = match (true) {
        request()->has('authors') => 'authors',
        request()->has('tags') => 'tags',
        default => 'query',
    };
@endphp

<div class="input-group-btn">
    <button
            type="button"
            class="btn btn-default dropdown-toggle"
            data-toggle="dropdown"
            aria-expanded="false"
            aria-haspopup="true"
    >
        <span id="{{ $searchTypeId }}" class="selected-type">{{ $searchTypes[$searchType] }}</span>
        <span class="caret" aria-hidden="true"></span>
    </button>
    <ul class="dropdown-menu">
        @foreach ($searchTypes as $type => $label)
            <li>
                <a href="#" data-target="{{ $type }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>
</div>
<div class="search-input-group">
    <input
            type="text"
            name="{{ $searchType }}"
            value="{{ request()->query($searchType) }}"
            class="form-control"
            placeholder="{{ xe_trans('xe::enterKeyword') }}"
            aria-labelledby="{{ $searchTypeId }}"
    >
    <button
            type="submit"
            class="btn-link"
            aria-label="{{ xe_trans('xe::search') }}"
    >
        <i class="xi-search" aria-hidden="true"></i>
    </button>
</div>
