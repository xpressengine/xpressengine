@php
    /**
     * @var array<string, mixed> $status
     */
@endphp

<li class="list-group-item">
    <div class="left-group">
        <p>
            {{ $status['type_label'] }}: {{ $status['status_label'] }} / {{ $status['process_label'] }}
        </p>

        @if ($status['expired'])
            <p>
                {{ xe_trans('operation.expiredHint') }}
            </p>
        @endif

        @if ($status['last_error'])
            <p>
                {{ $status['last_error'] }}
            </p>
        @endif

        @if ($status['recovery_reason'])
            <p>
                {{ $status['recovery_reason'] }}
            </p>
        @endif
    </div>
</li>
