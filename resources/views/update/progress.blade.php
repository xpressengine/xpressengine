@php
    /**
     * @var array<string, mixed> $status
     */
@endphp

<li class="list-group-item">
    <div class="left-group">
        <p>{{ $status['type'] ?? 'Unknown' }}: {{ $status['status'] }} / {{ $status['process'] }}
        </p>

        @if ($status['expired'])
            <p>{{ xe_trans('xe::timeoutExceeded') }}. Process termination must be confirmed before
                recovery.</p>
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
