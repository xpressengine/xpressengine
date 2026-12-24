@php
    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, object> $extensions
     * @var array<int|string, string> $extensionCategories
     * @var array<int, array{name: string, order: string, order_type: string}> $orderTypes
     * @var string $saleType
     * @var \stdClass $storeExtensionCounts
     * @var string|null $storeError
     */
    $saleTabs = [
        'free' => [xe_trans('xe::noCharge'), $storeExtensionCounts->free ?? 0],
        'charge' => [xe_trans('xe::charge'), $storeExtensionCounts->charge ?? 0],
        'my_site' => [xe_trans('xe::purchased') . ' ' . xe_trans('xe::extension'), $storeExtensionCounts->mySite ?? 0],
    ];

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

    $category = request()->query('category') ?? '';
    $orderKey = request()->query('order_key') ?? '';
    $filters = [];

    if ($extensionCategories) {
        $filters['category'] = [
            'icon' => 'xi-label',
            'label' => $extensionCategories[$category] ?? xe_trans('xe::category'),
            'selected' => $category,
            'options' => ['' => xe_trans('xe::all')] + $extensionCategories,
        ];
    }

    if ($orderTypes) {
        $filters['order_key'] = [
            'icon' => 'xi-sort',
            'label' => $orderTypes[$orderKey]['name'] ?? xe_trans('xe::order'),
            'selected' => $orderKey,
            'options' => array_map(static fn (array $order) => $order['name'], $orderTypes),
        ];
    }
@endphp

@section('page_title')
    <h2>{{ xe_trans('xe::addExtension') }}</h2>
@endsection

@section('page_description')
    <small>{{ xe_trans('xe::addExtensionDescription') }}</small>
@endsection

<div class="row">
    <div class="col-sm-12">
        @if ($storeError)
            <div class="alert alert-danger" role="alert" style="margin-bottom: 20px;">
                <p>
                    <i class="xi-warning-triangle-o" aria-hidden="true"></i>
                    {{ $storeError }}
                </p>
                <a
                        href="{{ request()->fullUrl() }}"
                        class="xu-button xu-button--default admin-button--active"
                >
                    {{ xe_trans('xe::retry') }}
                </a>
            </div>
        @endif

        <form
                method="get"
                action="{{ route('settings.extension.install') }}"
                class="plugin-install-form"
                role="search"
                aria-label="{{ xe_trans('xe::search') }}"
        >
            <input type="hidden" name="sale_type" value="{{ $saleType }}">
            <input type="hidden" name="category" value="{{ $category }}">
            <input type="hidden" name="order_key" value="{{ $orderKey }}">
            <input type="hidden" name="target" value="{{ request()->query('target') }}">

            <div class="admin-tab-info">
                <ul class="admin-tab-info-list">
                    @foreach ($saleTabs as $type => [$label, $count])
                        <li @class([$type, 'on' => $saleType === $type])>
                            <button
                                    type="button"
                                    class="__plugin-install-link admin-tab-info-list__link"
                                    data-type="sale_type"
                                    data-value="{{ $type }}"
                                    aria-pressed="{{ $saleType === $type ? 'true' : 'false' }}"
                            >
                                {{ $label }}
                                <span class="admin-tab-info-list__count">{{ $count }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="panel-heading">
                <div class="search-group-box">
                    <div class="input-group search-group">
                        <div class="input-group-btn">
                            <button
                                    type="button"
                                    class="btn btn-default dropdown-toggle"
                                    data-toggle="dropdown"
                                    aria-expanded="false"
                            >
                                <span id="extension-search-type" class="selected-type">{{ $searchTypes[$searchType] }}</span>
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
                                    aria-labelledby="extension-search-type"
                            >
                            <button
                                    type="submit"
                                    class="btn-link"
                                    aria-label="{{ xe_trans('xe::search') }}"
                            >
                                <i class="xi-search" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="input-group-btn">
                            <a
                                    href="{{ route('settings.plugins.manage.upload', ['type' => 'extension']) }}"
                                    class="xu-button xu-button--default admin-button--active"
                                    data-toggle="xe-page-modal"
                            >
                                <i class="xi-upload" aria-hidden="true"></i>
                                {{ xe_trans('xe::extension') }} {{ xe_trans('xe::upload') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            @if ($filters)
                <div class="clearfix" style="margin-bottom: 12px;">
                    <div class="pull-right">
                        @foreach ($filters as $name => $filter)
                            <div class="dropdown" style="display: inline-block;">
                                <button
                                        type="button"
                                        class="btn btn-default--transparent dropdown-toggle"
                                        data-toggle="dropdown"
                                        aria-expanded="false"
                                >
                                    <i @class([e($filter['icon'])]) aria-hidden="true"></i>
                                    <span class="__xe_text">{{ $filter['label'] }}</span>
                                    <span class="caret" aria-hidden="true"></span>
                                </button>
                                <ul
                                        class="dropdown-menu dropdown-menu-right"
                                        style="overflow: auto; max-height: 240px;"
                                >
                                    @foreach ($filter['options'] as $value => $label)
                                        <li @class(['active' => (string) $filter['selected'] === (string) $value])>
                                            <a
                                                    href="#"
                                                    class="__plugin-install-link"
                                                    data-type="{{ $name }}"
                                                    data-value="{{ $value }}"
                                            >
                                                {{ $label }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </form>

        @if ($extensions->isNotEmpty())
            <ul
                    class="list-group list-card list-extension"
                    aria-label="{{ xe_trans('xe::extension') }}"
            >
                @foreach ($extensions as $extension)
                    @include($_skin::view('extension.item'))
                @endforeach
            </ul>

            {{ $extensions->links($_skin::view('install.pagination')) }}
        @elseif (!$storeError)
            @php
                $hasActiveFilter = request()->anyFilled(['query', 'authors', 'tags', 'category']);
            @endphp
            @include($_skin::view('empty'), [
                'message' => xe_trans($hasActiveFilter ? 'xe::noSearchResults' : 'xe::noExistExtension'),
                'icon' => $hasActiveFilter ? 'xi-search' : 'xi-puzzle',
            ])
        @endif
    </div>
</div>

<form
        action="{{ route('settings.plugins.install') }}"
        method="POST"
        id="xe-install-plugin"
>
    @csrf
    <input type="hidden" name="pluginId[]">
</form>

<script>
    $(function () {
        const $searchForm = $('.plugin-install-form');

        $searchForm.on('click', '.search-group .dropdown-menu a[data-target]', function (event) {
            event.preventDefault();
            $searchForm.find('.search-input-group input').attr('name', this.dataset.target);
            $searchForm.find('.selected-type').text(this.textContent.trim());
        });

        $searchForm.on('click', '.__plugin-install-link', function (event) {
            event.preventDefault();
            $searchForm.find('input[name="' + this.dataset.type + '"]').val(this.dataset.value);
            $searchForm.trigger('submit');
        });

        $('.list-extension').on('click', '.plugin-install', function (event) {
            event.preventDefault();
            const $installForm = $('#xe-install-plugin');
            $installForm.find('[name="pluginId[]"]').val(this.dataset.target);
            $installForm.trigger('submit');
        });
    });
</script>
