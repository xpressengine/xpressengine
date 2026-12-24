@php
    use Request as GlobalRequest;
    use Illuminate\Support\Facades\Request;

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, object> $extensions
     * @var object $extension
     * @var int $idx
     * @var array<array-key, mixed> $extensionCategories
     * @var mixed $category
     *
     * @var array<int, array{
     *     name: string,
     *     order: string,
     *     order_type: string
     * }> $orderTypes
     *
     * @var \stdClass $storeExtensionCounts
     * @var string|null $storeError
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::addExtension') }}
    </h2>
@stop

@section('page_description')
    <small>
        {{ xe_trans('xe::addExtensionDescription') }}
    </small>
@endsection

<div class="row">
    <div class="col-sm-12">
        @if (!empty($storeError))
            <div
                    class="alert alert-danger"
                    role="alert"
                    style="margin-bottom: 20px;"
            >
                <p><i class="xi-warning-triangle-o"></i> {{ $storeError }}</p>
                <a href="{{ route('settings.extension.install') }}"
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
            <input
                type="hidden"
                value="{{ Request::query('sale_type', 'free') }}"
                name="sale_type"
            />
            <input
                type="hidden"
                value="{{ Request::query('category', '') }}"
                name="category"
            />
            <input
                type="hidden"
                value="{{ Request::query('order_key', '') }}"
                name="order_key"
            />
            <input
                type="hidden"
                value="{{ Request::query('target', '') }}"
                name="target"
            />

            <div class="admin-tab-info">
                <ul class="admin-tab-info-list" role="tablist">
                    <li
                        @class([
                                'free',
                                'on' => Request::query('sale_type', 'free') == 'free',
                            ])
                            role="tab"
                            aria-selected="{{ Request::query('sale_type', 'free') == 'free' ? 'true' : 'false' }}"
                    >
                        <a
                                href="#"
                                class="__plugin-install-link admin-tab-info-list__link"
                                data-type="sale_type"
                                data-value="{{ 'free' }}"
                        >{{ xe_trans('xe::noCharge') }} <span
                                class="admin-tab-info-list__count">{{ $storeExtensionCounts->free ?? 0 }}</span></a>
                    </li>
                    <li
                        @class([
                                'charge',
                                'on' => Request::query('sale_type') == 'charge',
                            ])
                            role="tab"
                            aria-selected="{{ Request::query('sale_type') == 'charge' ? 'true' : 'false' }}"
                    >
                        <a
                                href="#"
                                class="__plugin-install-link admin-tab-info-list__link"
                                data-type="sale_type"
                                data-value="{{ 'charge' }}"
                        >{{ xe_trans('xe::charge') }} <span
                                class="admin-tab-info-list__count">{{ $storeExtensionCounts->charge ?? 0 }}</span></a>
                    </li>
                    <li
                        @class([
                                'my_site',
                                'on' => Request::query('sale_type') == 'my_site',
                            ])
                            role="tab"
                            aria-selected="{{ Request::query('sale_type') == 'my_site' ? 'true' : 'false' }}"
                    >
                        <a
                            href="#"
                            class="__plugin-install-link admin-tab-info-list__link"
                            data-type="sale_type"
                            data-value="{{ 'my_site' }}"
                        >{{ xe_trans('xe::purchased') }} {{ xe_trans('xe::extension') }} <span
                                class="admin-tab-info-list__count"
                            >{{ $storeExtensionCounts->mySite ?? 0 }}</span></a>
                    </li>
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
                                    aria-haspopup="true"
                            >
                                <span class="selected-type">
                                    @if (GlobalRequest::has('tags'))
                                        {{ xe_trans('xe::tag') }}
                                    @elseif (GlobalRequest::has('authors'))
                                        {{ xe_trans('xe::creatorName') }}
                                    @else
                                        {{ xe_trans('xe::keyword') }}
                                    @endif
                                </span>
                                <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu" role="menu">
                                <li role="menuitem"><a href="#"
                                        data-target="query"><span>{{ xe_trans('xe::keyword') }}</span></a>
                                </li>
                                <li role="menuitem"><a href="#"
                                        data-target="authors"><span>{{ xe_trans('xe::creatorName') }}</span></a>
                                </li>
                                <li role="menuitem"><a href="#"
                                        data-target="tags"><span>{{ xe_trans('xe::tag') }}</span></a>
                                </li>
                            </ul>
                        </div>
                        <div class="search-input-group">
                            <input
                                type="text"
                                class="form-control"
                                placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                @if (Request::has('authors')) value="{{ Request::query('authors') }}" name="authors"
                                @elseif (Request::has('tags'))
                                    value="{{ Request::query('tags') }}" name="tags"
                                @else
                                   value="{{ Request::query('query') }}" name="query" @endif
                            >
                            <button
                                    type="submit"
                                    class="btn-link"
                                    aria-label="{{ xe_trans('xe::search') }}"
                            >
                                <i class="xi-search"></i><span
                                    class="sr-only">{{ xe_trans('xe::search') }}</span>
                            </button>
                        </div>
                        <div class="input-group-btn">
                            <a
                                    href="{{ route('settings.plugins.manage.upload', ['type' => 'extension']) }}"
                                    class="xu-button xu-button--default admin-button--active"
                                    data-toggle="xe-page-modal"
                            ><i class="xi-upload"></i> {{ xe_trans('xe::extension') }}
                                {{ xe_trans('xe::upload') }}</a>
                        </div>
                    </div>
                </div>
            </div>

            <h3 class="blind">
                플러그인 카드 리스트
            </h3>
            @if (!empty($extensionCategories) || !empty($orderTypes))
                <div class="clearfix" style="margin-bottom: 12px;">
                    <div class="pull-right">
                        @if (!empty($extensionCategories))
                            <div class="dropdown" style="display: inline-block">
                                <button
                                        type="button"
                                        class="btn btn-default--transparent dropdown-toggle"
                                        data-toggle="dropdown"
                                        aria-expanded="true"
                                        aria-haspopup="true"
                                >
                                    <i class="xi-label"></i>
                                    <span class="__xe_text">
                                        @if (Request::query('category', '') != '' && isset($extensionCategories[Request::query('category')]))
                                            {{ $extensionCategories[Request::query('category')] }}
                                        @else
                                            {{ xe_trans('xe::category') }}
                                        @endif
                                    </span> <span class="caret"></span>
                                </button>
                                <ul
                                        class="dropdown-menu dropdown-menu-right"
                                        role="menu"
                                        style="overflow: auto; max-height: 240px;"
                                >
                                    <li role="menuitem"><a
                                            href="#"
                                            class="__plugin-install-link"
                                            data-type="category"
                                            data-value=""
                                        >{{ xe_trans('xe::all') }}</a></li>
                                    @foreach ($extensionCategories as $value => $category)
                            @php
                                /**
                                 * @var int|string $value
                                 */
                            @endphp
                                        <li role="menuitem"
                                            @class(['active' => Request::query('category') == $value])
                                        ><a
                                                href="#"
                                                class="__plugin-install-link"
                                                data-type="category"
                                                data-value="{{ $value }}"
                                            >{{ $category }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (!empty($orderTypes))
                            <div class="dropdown" style="display: inline-block">
                                <button
                                        type="button"
                                        class="btn btn-default--transparent dropdown-toggle"
                                        data-toggle="dropdown"
                                        aria-expanded="true"
                                        aria-haspopup="true"
                                >
                                    <i class="xi-sort"></i>
                                    <span class="__xe_text">
                                        @if (Request::query('order_key', '') != '' && isset($orderTypes[Request::query('order_key')]))
                                            {{ $orderTypes[Request::query('order_key')]['name'] }}
                                        @else
                                            {{ xe_trans('xe::order') }}
                                        @endif
                                    </span> <span class="caret"></span>
                                </button>
                                <ul
                                        class="dropdown-menu dropdown-menu-right"
                                        role="menu"
                                        style="overflow: auto; max-height: 240px;"
                                >
                                    @foreach ($orderTypes as $idx => $value)
                            @php
                                /**
                                 * @var array{
                                 *     name: string,
                                 *     order: string,
                                 *     order_type: string
                                 * } $value
                                 */
                            @endphp
                                        <li role="menuitem"
                                            @class(['active' => Request::query('order_key') == $idx])
                                        ><a
                                                href="#"
                                                class="__plugin-install-link"
                                                data-type="order_key"
                                                data-value="{{ $idx }}"
                                            >{{ $value['name'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </form>

        @if ($extensions->count() > 0)
            <ul class="list-group list-card list-extension">
                @foreach ($extensions as $idx => $extension)
                    @include($_skin::view('extension.item'))
                @endforeach
            </ul>

            <div>
                {!! $extensions->links($_skin::view('install.pagination'), ['paginator' => $extensions]) !!}
            </div>
        @else
            @php
                /**
                 * @var bool $hasActiveFilter
                 * @var string $message
                 * @var string $icon
                 */
                $hasActiveFilter =
                    Request::has('query') ||
                    Request::has('authors') ||
                    Request::has('tags') ||
                    (Request::has('category') && Request::query('category') != '');
                if (!empty($storeError)) {
                    $message = $storeError;
                    $icon = 'xi-warning-triangle-o';
                } elseif ($hasActiveFilter) {
                    $message = xe_trans('xe::noSearchResults');
                    $icon = 'xi-search';
                } else {
                    $message = xe_trans('xe::noExistExtension');
                    $icon = 'xi-puzzle';
                }
            @endphp
            @include($_skin::view('empty'))
        @endif
    </div>
</div>

<form
        action="{{ route('settings.plugins.install') }}"
        method="POST"
        id="xe-install-plugin"
>
    {{ csrf_field() }}
    <input type="hidden" name="pluginId[]">
</form>

{{-- blade-formatter-disable --}}
<script>
    $(function(){
        $(document).on('click','.plugin-install',function(e){
            e.preventDefault();
            $("#xe-install-plugin").find('[name="pluginId[]"]').val($(this).data('target'));
            $("#xe-install-plugin").submit();
        });

        $(document).on('click','.search-group .dropdown-menu li a',function(e){
            e.preventDefault();
            $(".search-group").find('input[type="text"]').attr('name', $(this).data('target'));
            $(".search-group").find('.selected-type').text($(this).text());
        });

        $('.__plugin-install-link').click(function (e) {
            e.preventDefault();
            var type = $(this).data('type');
            var value = $(this).data('value');
            var $input = $('.plugin-install-form').find('input[name="' + type + '"]');
            if ($input.length) {
                $input.val(value);
            }
            $('.plugin-install-form').submit();
        });
    });
</script>
{{-- blade-formatter-enable --}}
