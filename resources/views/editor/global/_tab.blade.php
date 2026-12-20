@php
    /**
     * @var string $_active
     */
@endphp

<ul class="nav nav-tabs">
    <li @class(['active' => $_active == 'detail'])>
        <a href="{{ route('settings.editor.global.detail') }}">
            {{ xe_trans('xe::detailSettings') }}
        </a>
    </li>
    <li @class(['active' => $_active == 'perm'])>
        <a href="{{ route('settings.editor.global.perm') }}">
            {{ xe_trans('xe::permission') }}
        </a>
    </li>
    <li @class(['active' => $_active == 'tool'])>
        <a href="{{ route('settings.editor.global.tool') }}">
            {{ xe_trans('xe::addTools') }}
        </a>
    </li>
</ul>
