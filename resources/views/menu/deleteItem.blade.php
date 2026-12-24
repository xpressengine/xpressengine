@php
    use App\Facades\XeSite;

    /**
     * @var \Xpressengine\Menu\Models\Menu $menu
     * @var \Xpressengine\Menu\Models\MenuItem $item
     * @var \Xpressengine\Menu\AbstractModule $menuType
     */
@endphp


@section('page_title', xe_trans('xe::deleteItem'))
@extends('menu.layout')
@section('menuContent')
    <form action="{{ route('settings.menu.delete.item', [$menu->getKey(), $item->getKey()]) }}"
            method="post"
    >
        @csrf
        @method('delete')

        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::deleteItem') }}<small>
                                    {{ xe_trans('xe::deleteItemConfirm', ['title' => $item->title]) }}
                                </small>
                            </h3>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="form-group">
                            @if ($item->getKey() === XeSite::getHomeInstanceId())
                                {{ xe_trans('xe::unableDeleteHomeMenuItem') }}
                            @elseif($item->getDescendantCount() > 0)
                                {!! xe_trans('xe::menuItemDeleteCautionHaveItems', ['count' => $item->getDescendantCount()]) !!}
                            @else
                                {{ $menuType->summary($item->getKey()) }}
                                <br />
                                {{ xe_trans('xe::menuItemDeleteCaution') }}
                                <br />
                                {{ xe_trans('xe::menuItemDeleteSiteErrorCaution') }}
                            @endif
                        </div>
                    </div>
                    <div class="panel-footer">
                        <div class="pull-right">
                            <a href="{{ route('settings.menu.index') }}"
                                class="btn btn-default">
                                {{ xe_trans('xe::cancel') }}
                            </a>

                            @if ($item->getKey() !== XeSite::getHomeInstanceId() && $item->getDescendantCount() == 0)
                                <button type="submit"
                                    class="btn btn-danger">
                                    {{ xe_trans('xe::delete') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
