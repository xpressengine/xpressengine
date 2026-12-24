@include('editor._title')

<div class="container-fluid container-fluid--part">
    @include('editor._tab', ['_active' => 'perm', 'instanceId' => null])
</div>

<div class="container-fluid container-fluid--part">
    @include('editor._permissionForm', ['action' => route('settings.editor.global.perm')])
</div>
