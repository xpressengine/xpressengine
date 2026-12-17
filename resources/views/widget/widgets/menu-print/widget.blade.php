@if (!$menuTree)
    Cannot found setup menu.
@else
    {{-- 메뉴는 __submenu.blade.php 를 반복적으로 호출해서 처리 --}}
    @include($_skin::getPath() . '.partials.print-menu', [
        '__menuList' => $menuTree,
        '__depth' => 1,
    ])
@endif
