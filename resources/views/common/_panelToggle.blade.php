<a
        data-toggle="collapse"
        data-parent="#{{ $panelParent ?? 'accordion' }}"
        @if ($useDataTarget ?? false)
            data-target="#{{ $panelId }}"
        @endif
        href="#{{ $panelId }}"
        class="btn-link panel-toggle"
>
    <i class="xi-angle-down"></i>
    <i class="xi-angle-up"></i>
    <span class="sr-only">
        {{ xe_trans($panelLabel ?? 'xe::fold') }}
    </span>
</a>
