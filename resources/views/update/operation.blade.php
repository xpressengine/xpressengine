@php
    /**
     * @var array<string, mixed> $status
     */

    use Illuminate\Support\Js;
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::updates') }}
    </h2>
@endsection

<div class="panel" id="__xe-operation">
    <div class="panel-body">
        <h3>
            Operation status
        </h3>
        <p>
            Refreshing status never unlocks or restarts an operation. A time limit does not prove
            that its process has ended.
        </p>
        <div
                id="__xe-operation-network"
                class="alert alert-warning"
                role="alert"
                hidden
        ></div>
        <div
                id="__xe-operation-result"
                class="alert alert-info"
                role="status"
                hidden
        ></div>
        <dl>
            <dt>Operation ID / type</dt>
            <dd id="__xe-operation-owner"></dd>
            <dt>Status / process</dt>
            <dd id="__xe-operation-state" aria-live="polite"></dd>
            <dt>Worker host / PID</dt>
            <dd id="__xe-operation-worker"></dd>
            <dt>Elapsed seconds</dt>
            <dd id="__xe-operation-elapsed"></dd>
            <dt>Last error</dt>
            <dd id="__xe-operation-error"></dd>
        </dl>
        <p id="__xe-operation-reason"></p>
        <section
                id="__xe-operation-failure"
                class="alert alert-danger"
                hidden
        >
            <h4></h4>
            <p class="description"></p>
            <p class="recommendation"></p>
        </section>
        <button
                type="button"
                class="xe-btn"
                id="__xe-operation-refresh"
        >
            Refresh status
        </button>

        <button
                type="button"
                class="xe-btn"
                id="__xe-operation-show-log"
        >
            Show / hide masked log
        </button>

        <button
                type="button"
                class="xe-btn xe-btn-danger"
                id="__xe-operation-recover"
                disabled
        >
            Recover ended operation
        </button>

        <a
                class="xe-btn xe-btn-primary"
                id="__xe-operation-retry"
                hidden
        >
            Review core update and retry
        </a>
        <p id="__xe-operation-retry-reason"></p>
        <p>For command-line diagnosis: <code>php artisan xe:operation:status</code>, then <code>php
                artisan xe:operation:log</code>. Recovery and retry are separate actions.</p>
        <div id="__xe-operation-log" hidden>
            <p id="__xe-operation-log-error" role="status"></p>
            <pre style="max-height: 420px; overflow: auto; white-space: pre-wrap;"></pre>
        </div>
    </div>
</div>

<script>
    jQuery(function ($) {
        const progressUrl = {{ Js::from((string) route('settings.operation.progress')) }};
        const recoveryUrl = {{ Js::from((string) route('settings.operation.recover')) }};
        const csrf = {{ Js::from(csrf_token()) }};
        let current = {{ Js::from($status) }};
        let timer = null;
        let busy = false;

        function display(data) {
            current = data;
            $('#__xe-operation-owner').text((data.id || 'Unknown') + ' / ' + (data.type || 'Unknown'));
            $('#__xe-operation-state').text(data.status + ' / ' + data.process + (data.expired ? ' (time limit exceeded)' : ''));
            $('#__xe-operation-worker').text((data.host || 'Unknown') + ' / ' + (data.pid || 'Unknown'));
            $('#__xe-operation-elapsed').text(data.elapsed_seconds === null ? 'Unknown' : data.elapsed_seconds);
            $('#__xe-operation-error').text(data.last_error || 'No error recorded. Inspect the log if the process stopped unexpectedly.');
            $('#__xe-operation-reason').text(data.recovery_reason || 'The process has ended. Recovery will archive the original state and release its lock; it will not restart the operation.');

            const failure = data.error;
            $('#__xe-operation-failure').prop('hidden', !failure);
            $('#__xe-operation-failure h4').text(failure ? failure.title : '');
            $('#__xe-operation-failure .description').text(failure ? failure.description : '');
            $('#__xe-operation-failure .recommendation').text(failure ? failure.recommendation : '');
            $('#__xe-operation-recover').prop('disabled', busy || !data.recoverable);
            $('#__xe-operation-retry').prop('hidden', !data.retry_url).attr('href', data.retry_url || '');
            $('#__xe-operation-retry-reason').text(data.retry_reason || 'Retry is available only after reviewing the failure and satisfying the existing resume conditions.');
            $('#__xe-operation-log pre').text(data.log || '');
            $('#__xe-operation-log-error').text(data.log_error || (data.log_truncated ? 'Showing the final 256 KiB; original log preserved.' : ''));
        }

        function refresh() {
            if (busy) return;
            clearTimeout(timer);
            busy = true;
            $('#__xe-operation-refresh, #__xe-operation-recover').prop('disabled', true);
            $.ajax({url: progressUrl, dataType: 'json', headers: {Accept: 'application/json'}, timeout: 15000})
                .done(function (response) {
                    if (!response.data || !response.data.status) {
                        $('#__xe-operation-network').prop('hidden', false).text('Unexpected progress response. Operation state is unknown; use Refresh status or the CLI. No recovery was performed.');
                        $('#__xe-operation-retry').prop('hidden', true);
                        return;
                    }

                    $('#__xe-operation-network').prop('hidden', true).text('');

                    display(response.data);

                    if (response.data.succeed === true && response.data.redirect) {
                        location.assign(response.data.redirect);
                    }
                })
                .fail(function () {
                    $('#__xe-operation-network').prop('hidden', false).text('Progress API communication failed. This does not mean the operation failed. The last observed state is shown; retrying in 3 seconds, or use Refresh status / the CLI.');
                    $('#__xe-operation-retry').prop('hidden', true);
                })
                .always(function () {
                    busy = false;
                    $('#__xe-operation-refresh').prop('disabled', false);
                    $('#__xe-operation-recover').prop('disabled', !current.recoverable || !$('#__xe-operation-network').prop('hidden'));
                    timer = setTimeout(refresh, 3000);
                });
        }

        $('#__xe-operation-refresh').on('click', refresh);

        $('#__xe-operation-show-log').on('click', function () {
            const log = $('#__xe-operation-log');

            log.prop('hidden', !log.prop('hidden'));
        });

        $('#__xe-operation-recover').on('click', function () {
            if (busy || !current.recoverable || !window.confirm('Archive and recover operation ' + current.id + '? It will not be restarted.')) return;
            clearTimeout(timer);
            busy = true;
            $('#__xe-operation-refresh, #__xe-operation-recover').prop(
                'disabled',
                true
            );

            $.ajax({
                url: recoveryUrl,
                method: 'POST',
                dataType: 'json',
                timeout: 15000,
                headers: {Accept: 'application/json'},
                data: {id: current.id, _token: csrf},
            })
                .done(function (response) {
                    $('#__xe-operation-result').prop('hidden', false).text(response.message + ' Backup: ' + response.backup);
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message;
                    $('#__xe-operation-result').prop('hidden', false).text(message || 'Recovery could not be confirmed. Refresh status before taking any further action; do not restart or delete state files.');
                })
                .always(function () {
                    busy = false;
                    refresh();
                });
        });

        display(current);
        refresh();
    });
</script>
