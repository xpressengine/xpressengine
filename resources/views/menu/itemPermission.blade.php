@php
    /**
     * @var \Xpressengine\Menu\Models\Menu $menu
     * @var \Xpressengine\Menu\Models\MenuItem $item
     * @var \Xpressengine\Menu\AbstractModule|null $menuType
     * @var array<string, mixed> $access
     * @var array<string, mixed> $visible
     */
    $isRoutable = $menuType !== null && $menuType::isRouteAble();
@endphp

@section('page_title')
    <h2>
        <a href="{{ route('settings.menu.edit.item', [$menu->id, $item->id]) }}">
            <i class="xi-arrow-left"></i>
            {{ $item->title . '-' . xe_trans('xe::editItemPermission') }}
        </a>
    </h2>
@endsection

@extends('menu.layout')
@section('menuContent')
    <form
            action="{{ route('settings.menu.update.permission.item', [$menu->id, $item->id]) }}"
            method="post"
    >
        @csrf
        @method('put')

        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::editItemPermissionDescription') }}
                            </h3>
                        </div>
                    </div>

                    <div class="panel-heading">
                        <div class="pull-left">
                            @include('menu.partial.itemControlPanel')
                        </div>
                    </div>

                    <div class="panel-body">
                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::accessPermission') }}
                            </label>
                            @if ($isRoutable)
                                <p class="help-block">{{ xe_trans('xe::menuItemAccessHelp') }}</p>
                            @elseif ($menuType instanceof \Xpressengine\Menu\MenuType\DirectLink)
                                <p class="help-block">{{ xe_trans('xe::menuItemDirectLinkAccessHelp') }}</p>
                            @endif
                            {!! uio('permission', $access) !!}
                        </div>

                        <hr/>

                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::visiblePermission') }}
                            </label>
                            <p class="help-block">{{ xe_trans('xe::menuItemVisibilityHelp') }}</p>
                            {!! uio('permission', $visible) !!}
                        </div>

                        @if ($isRoutable)
                            <p class="alert alert-info">{{ xe_trans('xe::menuItemModulePermissionHelp') }}</p>
                        @endif
                    </div>

                    <div class="panel-footer">
                        <div class="pull-right">
                            <button type="submit" class="btn btn-primary btn-lg">
                                {{ xe_trans('xe::update') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
