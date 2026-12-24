@include('editor._title')

<div class="container-fluid container-fluid--part">
    @include('editor._tab', ['_active' => 'tool', 'instanceId' => null])
</div>

<div class="container-fluid container-fluid--part">
    @include('editor._toolForm', ['instanceId' => null])
</div>
