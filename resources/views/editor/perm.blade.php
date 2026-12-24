@include('editor._title')

@include('editor._tab', ['_active' => 'perm', 'instanceId' => $instanceId])

@include('editor._permissionForm', ['action' => route('settings.editor.setting.perm', $instanceId)])
