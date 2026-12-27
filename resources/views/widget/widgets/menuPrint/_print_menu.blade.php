@php
    /**
     * @var int $__depth
     * @var iterable<\Xpressengine\Menu\Models\MenuItem> $__menuList
     * @var \Xpressengine\Menu\Models\MenuItem $menu
     *
     * @var array{
     *     menu_id: string,
     *     limit_depth: int
     * } $config
     *
     * @var class-string<\Xpressengine\Skin\Constructs\GenericSkin> $_skin
     */
@endphp

<ul
        @class([
            'xe-widget xe-widget-type--menuprint __xe-widget xe-menu',
            $__depth == 1 ? 'xe-menu--top' : 'xe-menu--sub',
            'xe-menu--depth-' . e($__depth),
        ])
        @if ($__depth == 1)
            data-widget-id="{{ $config['menu_id'] }}"
            data-widget="menuPrint"
        @endif
>
    @foreach ($__menuList as $menu)
        <li
                @class([
                    'xe-menu__item',
                    'xe-menu__item--active' => $menu['selected'],
                    'xe-menu--depth-' . e($__depth),
                ])
                data-menu-type="{{ $menu['type'] }}"
        >
            <a
                    href="{{ url($menu['url']) }}"
                    @class([
                        'xe-menu__link',
                        $__depth == 1 ? 'xe-menu__link--top' : 'xe-menu__link--sub',
                        'xe-menu__link--target-new' => $menu['target'] == '_blank',
                        'xe-menu__link--target-bookmark' => $menu['url'] === '#',
                    ])
                    @if ($menu['target'] !== '_self')
                        target="{{ $menu['target'] }}"
                    @endif
                    @if ($menu['target'] === '_blank')
                        rel="noreferrer noopener"
                    @endif
            >
                <span class="xe-menu__text">
                    {{ $menu['link'] }}
                </span>
            </a>

            @if (isset($menu['children']) && count($menu['children']) && $__depth < $config['limit_depth'])
                @include($_skin::getPath() . '._print_menu', [
                    '__menuList' => $menu['children'],
                    '__depth' => $__depth + 1,
                ])
            @endif
        </li>
    @endforeach
</ul>
