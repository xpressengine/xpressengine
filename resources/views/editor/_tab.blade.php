@php
    /**
     * @var string $_active
     */
    /**
     * @var string $instanceId
     */
@endphp

<ul class="nav nav-tabs">
    <li @class(['active' => $_active == 'detail'])>
        <a href="{{ route('settings.editor.setting.detail', $instanceId) }}">
            {{ xe_trans('xe::detailSettings') }}
        </a>
    </li>
    <li @class(['active' => $_active == 'perm'])>
        <a href="{{ route('settings.editor.setting.perm', $instanceId) }}">
            {{ xe_trans('xe::permission') }}
        </a>
    </li>
    <li @class(['active' => $_active == 'tool'])>
        <a href="{{ route('settings.editor.setting.tool', $instanceId) }}">
            {{ xe_trans('xe::addTools') }}
        </a>
    </li>
</ul>
