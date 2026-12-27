@php
    /**
     * @var string $action
     * @var array<string, array<string, mixed>> $permArgs
     */
@endphp

<div class="panel-group" role="tablist" aria-multiselectable="true">
    <div class="panel">
        <div class="panel-heading">
            <div class="pull-left">
                <h3 class="panel-title">
                    {{ xe_trans('xe::permission') }}
                </h3>
            </div>
        </div>

        <div class="panel-collapse collapse in">
            <form method="post" action="{{ $action }}">
                @csrf
                @include('editor._permissionFields')
            </form>
        </div>
    </div>
</div>
