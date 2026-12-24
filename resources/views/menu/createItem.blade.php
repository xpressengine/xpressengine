@php
    /**
     * @var \Xpressengine\Menu\Models\Menu $menu
     * @var \Xpressengine\Menu\AbstractModule $menuType
     * @var string $siteKey
     * @var int $maxDepth
     * @var mixed $selectedType
     * @var mixed $parent
     * @var \Xpressengine\Config\ConfigEntity $menuConfig
     * @var array<string, string> $oldItemImages
     */
    $isRoutable = $menuType::isRouteAble();
    $hasOldInput = session()->hasOldInput();
    $inheritTheme = !$hasOldInput || old('parentTheme');
    $oldUrl = old('itemUrl');
    $parent = old('parent', $parent);
    $itemTarget = old('itemTarget', '_self');

    $targetOptions = [
        '_self' => 'xe::itemTargetOption_sameFrame',
        '_blank' => 'xe::itemTargetOption_newWindow',
        '_parent' => 'xe::itemTargetOption_parentFrame',
        '_top' => 'xe::itemTargetOption_topFrame',
    ];

    $imageFields = [
        'PC' => [
            'basicImage' => 'xe::default',
            'hoverImage' => 'xe::hover',
            'selectedImage' => 'xe::selected',
        ],
        'Mobile' => [
            'mBasicImage' => 'xe::default',
            'mHoverImage' => 'xe::hover',
            'mSelectedImage' => 'xe::selected',
        ],
    ];
@endphp

@section('page_title')
    <h2>
        <a
                href="{{ route('settings.menu.index') }}"
                aria-label="{{ xe_trans('xe::back') }}"
        >
            <i class="xi-arrow-left" aria-hidden="true"></i>
        </a>
        {{ xe_trans('xe::newItem') }}
    </h2>
@endsection

@extends('menu.layout')

@section('menuContent')
    <form
            action="{{ route('settings.menu.store.item', $menu->id) }}"
            method="post"
            enctype="multipart/form-data"
    >
        @csrf

        <input type="hidden" name="selectedType" value="{{ $selectedType }}">
        <input type="hidden" name="siteKey" value="{{ $siteKey }}">
        <input type="hidden" name="menuId" value="{{ $menu->id }}">
        <input type="hidden" name="itemOrdering" value="0">

        <div class="col-md-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::newItemDescription') }}
                            </h3>
                        </div>
                        <div class="pull-right">
                            <a
                                    data-toggle="collapse"
                                    data-parent="#accordion"
                                    href="#collapseOne"
                                    class="btn-link panel-toggle"
                            >
                                <i class="xi-angle-down"></i>
                                <i class="xi-angle-up"></i>
                                <span class="sr-only">
                                    {{ xe_trans('xe::fold') }}
                                </span>
                            </a>
                        </div>
                    </div>

                    <div class="panel-body" id="collapseOne">
                        <div class="form-group">
                            <label for="item-active">
                                {{ xe_trans('xe::menu') }} {{ xe_trans('xe::activation') }}<br>
                                <small>{{ xe_trans('xe::itemActivatedDescription') }}</small>
                            </label>

                            <div class="xe-btn-toggle pull-right">
                                <label>
                                    <span class="sr-only">{{ xe_trans('xe::activation') }}</span>
                                    <input
                                            type="checkbox"
                                            @checked(!$hasOldInput || old('itemActivated'))
                                            value="1"
                                            id="item-active"
                                            name="itemActivated"
                                    />
                                    <span class="toggle"></span>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="item-url">URL</label>

                            <div class="input-group">
                                @if ($isRoutable)
                                    <span class="input-group-addon" id="basic-addon1">
                                        /
                                    </span>
                                @endif

                                <input
                                        type="text"
                                        id="item-url"
                                        name="itemUrl"
                                        class="form-control"
                                        value="{{ is_string($oldUrl) ? $oldUrl : '' }}"
                                        @if ($isRoutable)
                                            aria-describedby="basic-addon1"
                                        @endif
                                />
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="itemTitle">{{ xe_trans('xe::menuTitle') }}</label>

                            <div class="row">
                                <div class="col-sm-4">
                                    <select name="parent" class="form-control">
                                        <option value="{{ $menu->id }}" @selected($parent == $menu->id)>
                                            {{ $menu->title }}
                                        </option>
                                        @include('menu.partial.itemOption', [
                                            'items' => $menu->items,
                                            'maxDepth' => $maxDepth,
                                        ])
                                    </select>
                                </div>
                                <div class="col-sm-8">
                                    <div class="inpt_bd">
                                        {!! uio('langText', [
                                            'id' => 'itemTitle',
                                            'langKey' => '',
                                            'name' => 'itemTitle',
                                        ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="item-description">
                                {{ xe_trans('xe::page') }}
                                {{ xe_trans('xe::description') }}
                            </label>

                            {!! uio('langTextArea', [
                                'id' => 'item-description',
                                'langKey' => '',
                                'name' => 'itemDescription',
                            ]) !!}
                        </div>
                        <div class="form-group">
                            <label for="item-target">
                                {{ xe_trans('xe::link') }} {{ xe_trans('xe::option') }}<br>
                                <small>{{ xe_trans('xe::itemTargetDescription') }}</small>
                            </label>

                            <select id="item-target" name="itemTarget" class="form-control">
                                @foreach ($targetOptions as $target => $label)
                                    <option value="{{ $target }}" @selected($itemTarget === $target)>
                                        {{ xe_trans($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::menuImage') }}<br>
                                <small>
                                    {{ xe_trans('xe::menuImageSpecDescription') }}
                                </small>
                            </label>
                            {!! uio('uiobject/xpressengine@formImage', [
                                'name' => 'menuImage',
                                'value' => $oldItemImages['menuImage'] ?? null,
                                'keepValue' => true,
                            ]) !!}
                        </div>

                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::menu') }} {{ xe_trans('xe::image') }}

                                <small>
                                    {{ xe_trans('xe::menuImageDescription') }}
                                </small>
                            </label>

                            <div class="well">
                                @foreach ($imageFields as $device => $fields)
                                    <div class="row">
                                        @foreach ($fields as $name => $label)
                                            <div class="col-sm-4">
                                                <label>{{ $device }} - {{ xe_trans($label) }}</label>

                                                {!! uio('uiobject/xpressengine@formImage', [
                                                    'name' => $name,
                                                    'value' => $oldItemImages[$name] ?? null,
                                                    'keepValue' => true,
                                                ]) !!}
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($isRoutable)
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::theme') }}
                                <small>{{ xe_trans('xe::menuThemeDescription') }}</small>
                            </h3>
                        </div>
                        <div class="pull-right">
                            <a
                                    data-toggle="collapse"
                                    data-parent="#accordion"
                                    href="#collapseTwo"
                                    class="btn-link panel-toggle"
                            >
                                <i class="xi-angle-down"></i>
                                <i class="xi-angle-up"></i>
                                <span class="sr-only">
                                    {{ xe_trans('xe::fold') }}
                                </span>
                            </a>
                        </div>
                    </div>
                    <div id="collapseTwo" class="panel-collapse collapse in">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <div class="checkbox">
                                    <label>
                                        <input
                                                type="checkbox"
                                                name="parentTheme"
                                                id="parentTheme"
                                                value="1"
                                                @checked($inheritTheme)
                                        />
                                        {{ xe_trans('xe::menuThemeInheritMode') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div
                                id="themeSelect"
                                @style(['display:none' => $inheritTheme])
                        >
                            {!! uio('themeSelect', [
                                'selectedTheme' => [
                                    'desktop' => $menuConfig->get('desktopTheme'),
                                    'mobile' => $menuConfig->get('mobileTheme'),
                                ],
                            ]) !!}
                        </div>
                    </div>
                </div>
            @endif

            {!! uio('menuType', [
                'menuType' => $menuType,
                'action' => 'createMenuForm',
                'param' => [],
            ]) !!}

            <div class="pull-right">
                <a
                        href="{{ url()->previous(route('settings.menu.index')) }}"
                        class="btn btn-default"
                >
                    {{ xe_trans('xe::cancel') }}
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ xe_trans('xe::submit') }}
                </button>
            </div>
        </div>
    </form>

    <script>
        jQuery(function ($) {
            $('#parentTheme').on('change', function () {
                $('#themeSelect').toggle(!this.checked);
            });
        });
    </script>
@endsection
