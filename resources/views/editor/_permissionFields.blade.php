@php
    /** @var array<string, array<string, mixed>> $permArgs */
    $permissions = [
        'html' => 'xe::htmlEditPermission',
        'tool' => 'xe::basicToolUsePermission',
        'upload' => 'xe::uploadPermission',
        'download' => 'xe::downloadPermission',
    ];
@endphp

<div class="panel-body">
    @foreach ($permissions as $key => $label)
        <div class="panel">
            <div class="panel-heading">
                <div class="pull-left">
                    <h4 class="panel-title">{{ xe_trans($label) }}</h4>
                </div>
            </div>

            <div class="panel-body">
                {!! uio('permission', $permArgs[$key]) !!}
            </div>
        </div>
    @endforeach
</div>

<div class="panel-footer">
    <div class="pull-right">
        <button type="submit" class="btn btn-primary">
            {{ xe_trans('xe::save') }}
        </button>
    </div>
</div>
