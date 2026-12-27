@php
    /**
     * @var string $_active
     * @var string|null $instanceId
     */
    $routePrefix = $instanceId === null ? 'settings.editor.global.' : 'settings.editor.setting.';
    $tabs = [
        'detail' => 'xe::detailSettings',
        'perm' => 'xe::permission',
        'tool' => 'xe::addTools',
    ];
@endphp

<ul class="nav nav-tabs">
    @foreach ($tabs as $tab => $label)
        <li @class(['active' => $_active === $tab])>
            <a href="{{ route($routePrefix.$tab, $instanceId ?? []) }}">
                {{ xe_trans($label) }}
            </a>
        </li>
    @endforeach
</ul>
