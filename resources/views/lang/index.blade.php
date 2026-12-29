@php
    use Illuminate\Support\Js;
    use App\Facades\XeFrontend;

    /**
     * @var mixed $selected_namespace
     * @var mixed $selected_keyword
     * @var array<int, string|null> $namespaces
     * @var string|null $namespace
     * @var array<int, object> $searchList
     * @var object $search
     * @var \Illuminate\Pagination\LengthAwarePaginator $pagination
     */

    XeFrontend::js('assets/core/xe-ui-component/js/xe-page.js')->load();
    XeFrontend::js('assets/core/xe-ui-component/js/xe-modal.js')->load();
@endphp

@section('page_title')
    <h2>{{ xe_trans('xe::multiLangSettings') }}</h2>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::multilingualInput') }}
                            </h3>
                        </div>
                        @if (auth()->user()?->isAdmin())
                            <a class="btn btn-default pull-right" href="{{ route('settings.lang.config') }}">{{ xe_trans('xe::localeSettings') }}</a>
                        @endif
                    </div>
                    <div class="panel-heading">
                        {{-- -todo: 좌측 분류, 우측 검색영역 --}}
                        {{-- <div class="pull-left"> --}}
                        {{-- <div class="btn-group btn-fillter" role="group"> --}}
                        {{-- <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-expanded="false"> --}}
                        {{-- <span class="caret"></span> --}}
                        {{-- </button> --}}
                        {{-- <ul class="dropdown-menu" role="menu"> --}}
                        {{-- <li class="active"><a href="#">전체</a></li> --}}
                        {{-- <li><a href="#">board</a></li> --}}
                        {{-- <li><a href="#">comment_service</a></li> --}}
                        {{-- <li><a href="#">user</a></li> --}}
                        {{-- <li><a href="#">xe</a></li> --}}
                        {{-- </ul> --}}
                        {{-- </div> --}}
                        {{-- </div> --}}
                        <div class="pull-right">
                            <div class="input-group search-group">
                                <form>
                                    <input
                                            type="hidden"
                                            name="namespace"
                                            value="{{ $selected_namespace ?: '' }}"
                                    />
                                    {{-- <div id="namespace" data-namespace="{{ $selected_namespace ?: '' }}"> --}}
                                    <div class="input-group-btn" id="__xe_namespace">
                                        <button
                                                type="button"
                                                class="btn btn-default dropdown-toggle"
                                                data-toggle="dropdown"
                                                aria-expanded="false"
                                        >
                                            {{ $selected_namespace ?: xe_trans('xe::all') }}
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu" role="menu">
                                            <li>
                                                <a href="#" data-namespace="">
                                                    {{ xe_trans('xe::all') }}
                                                </a>
                                            </li>
                                            @foreach ($namespaces as $namespace)
                                                <li>
                                                    <a
                                                            href="#"
                                                            data-namespace="{{ $namespace }}"
                                                    >
                                                        {{ $namespace }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="search-input-group">
                                        <input
                                                type="text"
                                                class="form-control"
                                                name="keyword"
                                                aria-label="Text input with dropdown button"
                                                placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                                value="{{ $selected_keyword }}"
                                        />
                                        <button
                                                class="btn-link"
                                                id="btn-search"
                                                type="submit"
                                        >
                                            <i class="xi-search"></i>
                                            <span
                                                    class="sr-only"
                                            >
                                                {{ xe_trans('xe::search') }}
                                            </span>
                                        </button>
                                    </div>
                                    {{-- </div> --}}
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body lang-settings">
                        @foreach ($searchList as $search)
                            @php
                                $keyString =
                                    ($search->namespace ? $search->namespace . '::' : '') .
                                    $search->item;
                            @endphp

                            <form>
                                <div class="form-group">
                                    <label for="item-title">
                                        {{ $keyString }}
                                    </label>
                                    @include('lang.editorbox', [
                                        'name' => $keyString,
                                        'langKey' => $keyString,
                                        'lines' => $search->lines,
                                        'multiline' => $search->multiline,
                                    ])
                                    <div class="input-group clearfix">
                                        <button
                                                type="button"
                                                class="btn btn-primary pull-right save"
                                                data-line-id="{{ $search->id }}"
                                        >
                                            {{ xe_trans('xe::save') }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endforeach
                    </div>
                    <div class="panel-footer">
                        <div class="pull-left">
                            {!! $pagination->render() !!}
                        </div>
                        <div class="pull-right">
                            <button
                                    type="button"
                                    class="btn btn-default"
                                    id="__xe_lang-import"
                            >
                                {{ xe_trans('xe::import') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.jQuery(function ($) {
        // @FIXME 네가 왜 여기서 나와
        $('button.save').on('click', function () {
            const url = XE.config.getters['router/origin'] + '/' + XE.config.state.router.settingsPrefix + '/lang/save'
            const translationFormData = $(this).closest('form').serialize();

            window.XE
                .put(url, translationFormData)
                .then(function () {
                    XE.toast('success', XE.Lang.trans('xe::saved'));
                })
                .catch(function () {
                    XE.toast('danger', XE.Lang.trans('xe::failed'));
                });
        });

        $('#__xe_namespace')
            .find('.dropdown-menu li a')
            .on('click', function () {
                const selectedLabel = $(this).text();
                const selectedNamespace = $(this).data('namespace');

                $(this)
                    .parents('.input-group-btn')
                    .find('.dropdown-toggle')
                    .html(selectedLabel + ' <span class="caret"></span>');

                $(this)
                    .closest('form')
                    .find('input[name="namespace"]')
                    .val(selectedNamespace);

                $('.open .dropdown-toggle').dropdown('toggle');

                return false;
            });

        $('#__xe_lang-import').on('click', function () {
            const url = {{ Js::from((string) route('settings.lang.import')) }};
            window.XE.pageModal(url);

            return false
        });
    });
</script>
