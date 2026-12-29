@php
    use Illuminate\Support\Js;

    /** @var array<string, mixed> $status */
    $messages = [
        'unknown' => xe_trans('operation.state.unknown'),
        'checkWarning' => xe_trans('operation.checkWarning'),
        'checkError' => xe_trans('operation.checkError'),
        'checkRecommendation' => xe_trans('operation.checkRecommendation'),
        'expired' => xe_trans('operation.state.expired'),
        'noError' => xe_trans('operation.noError'),
        'recoverable' => xe_trans('operation.recoverable'),
        'interruptedHint' => xe_trans('operation.interruptedHint'),
        'logTruncated' => xe_trans('operation.logTruncated'),
        'unexpectedProgress' => xe_trans('operation.unexpectedProgress'),
        'progressFailed' => xe_trans('operation.progressFailed'),
        'confirmRecovery' => xe_trans('operation.confirmRecovery'),
        'backup' => xe_trans('operation.backup'),
        'recoveryUnconfirmed' => xe_trans('operation.recoveryUnconfirmed'),
    ];
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::updates') }}
    </h2>
@endsection

<style>
    #__xe-operation {
        max-width: 1040px;
        overflow-wrap: anywhere;
        line-height: 1.6;
    }
    #__xe-operation [hidden] { display: none; }
    #__xe-operation .panel-body { padding: 24px; }
    #__xe-operation h3 { margin: 0 0 8px; font-size: 18px; }
    #__xe-operation dl {
        display: grid;
        grid-template-columns: minmax(170px, 22%) minmax(0, 1fr);
        margin: 20px 0;
        border-top: 1px solid #dfe1e6;
    }
    #__xe-operation dt, #__xe-operation dd {
        margin: 0;
        padding: 10px 14px;
        border-bottom: 1px solid #ebecf0;
    }
    #__xe-operation dt { background: #f7f8fa; color: #505f79; }
    #__xe-operation-state { font-weight: 600; }
    #__xe-operation-state[data-state="failed"] { color: #b42318; }
    #__xe-operation-state[data-state="succeed"] { color: #16734a; }
    #__xe-operation-failure {
        padding: 16px 18px;
        background: #fff6f5;
        border: 1px solid #f1d2ce;
        border-left: 3px solid #d04437;
        color: #72332e;
    }
    #__xe-operation-failure h4 { margin: 0 0 8px; font-size: 16px; }
    #__xe-operation-failure h5 { margin: 14px 0 6px; font-weight: 600; }
    #__xe-operation-failure code {
        display: block;
        padding: 10px 12px;
        background: #fff;
        color: #58312e;
    }
    #__xe-operation-failure .recommendation { margin-top: 12px; }
    #__xe-operation .operation-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 16px 0;
    }
    #__xe-operation .operation-cli {
        margin: 20px 0 0;
        padding-top: 16px;
        border-top: 1px solid #ebecf0;
        color: #5e6c84;
    }
    #__xe-operation .operation-cli code { background: #f4f5f7; color: #344563; white-space: normal; }
    @media (max-width: 600px) {
        #__xe-operation .panel-body { padding: 16px; }
        #__xe-operation dl { grid-template-columns: minmax(0, 1fr); }
        #__xe-operation dt { padding: 8px 0 0; border: 0; background: none; font-size: 12px; }
        #__xe-operation dd { padding: 2px 0 8px; }
    }
</style>
<div class="panel" id="__xe-operation">
    <div class="panel-body">
        <h3>
            {{ xe_trans('operation.status') }}
        </h3>
        <p class="text-muted">
            {{ xe_trans('operation.refreshHint') }}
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
            <dt>
                {{ xe_trans('operation.idType') }}
            </dt>
            <dd id="__xe-operation-owner"></dd>

            <dt>
                {{ xe_trans('operation.statusProcess') }}
            </dt>
            <dd id="__xe-operation-state" aria-live="polite"></dd>

            <dt>
                {{ xe_trans('operation.workerHostPid') }}
            </dt>
            <dd id="__xe-operation-worker"></dd>

            <dt>
                {{ xe_trans('operation.elapsedSeconds') }}
            </dt>
            <dd id="__xe-operation-elapsed"></dd>

            <dt>
                {{ xe_trans('operation.lastError') }}
            </dt>
            <dd id="__xe-operation-error"></dd>
        </dl>
        <section
                id="__xe-operation-failure"
                class="alert alert-danger"
                aria-labelledby="__xe-operation-failure-title"
                style="overflow-wrap: anywhere; white-space: normal;"
                hidden
        >
            <h4 id="__xe-operation-failure-title"></h4>
            <p class="description"></p>
            <div class="top-line" hidden>
                <h5>{{ xe_trans('operation.topLine') }}</h5>
                <code style="white-space: pre-wrap;"></code>
            </div>
            <p class="recommendation"></p>
            <div class="doctor-checks" hidden>
                <h5>{{ xe_trans('operation.doctorChecks') }}</h5>
                <ul></ul>
            </div>
        </section>
        <p id="__xe-operation-reason"></p>
        <div class="operation-actions">
        <button
                type="button"
                class="xe-btn"
                id="__xe-operation-refresh"
        >
            {{ xe_trans('operation.refresh') }}
        </button>

        <button
                type="button"
                class="xe-btn"
                id="__xe-operation-show-log"
        >
            {{ xe_trans('operation.toggleLog') }}
        </button>

        <button
                type="button"
                class="xe-btn xe-btn-danger"
                id="__xe-operation-recover"
                disabled
        >
            {{ xe_trans('operation.recover') }}
        </button>

        <a
                class="xe-btn xe-btn-primary"
                id="__xe-operation-retry"
                hidden
        >
            {{ xe_trans('operation.retry') }}
        </a>
        </div>
        <p id="__xe-operation-retry-reason"></p>
        <p class="operation-cli">
            {!! strtr(e(xe_trans('operation.cliHint')), [
                ':status' => '<code>php artisan xe:operation:status</code>',
                ':log' => '<code>php artisan xe:operation:log</code>',
            ]) !!}
        </p>
        <div id="__xe-operation-log" hidden>
            <p id="__xe-operation-log-error" role="status"></p>
            <pre style="max-height: 420px; overflow: auto; white-space: pre-wrap;"></pre>
        </div>
    </div>
</div>

<script>
    jQuery(function ($) {
        const progressUrl = {{ Js::from(route('settings.operation.progress')) }};
        const recoveryUrl = {{ Js::from(route('settings.operation.recover')) }};
        const csrf = {{ Js::from(csrf_token()) }};
        const messages = {{ Js::from($messages) }};

        let current = {{ Js::from($status) }};
        let timer = null;
        let busy = false;

        function displayFailure(failure) {
            const $failure = $('#__xe-operation-failure');
            $failure.prop('hidden', !failure);
            $failure.find('h4').text(failure?.title || '');
            $failure.find('.description').text(failure?.description || '');
            $failure.find('.recommendation').text(failure?.recommendation || '');

            const topLine = failure?.top_line || '';
            $failure.find('.top-line').prop('hidden', !topLine).find('code').text(topLine);

            const checks = Array.isArray(failure?.doctor_checks) ? failure.doctor_checks : [];
            const $checks = $failure.find('.doctor-checks').prop('hidden', !checks.length);
            const $list = $checks.find('ul').empty();
            for (const check of checks) {
                const status = check.status === 'warning' ? messages.checkWarning
                    : check.status === 'error' ? messages.checkError : messages.unknown;
                const $item = $('<li>');
                $('<strong>').text(status + ': ' + check.name).appendTo($item);
                $('<p>').text(check.detail).appendTo($item);
                if (check.recommendation) {
                    $('<p>').text(messages.checkRecommendation + ': ' + check.recommendation).appendTo($item);
                }
                $list.append($item);
            }
        }

        function display(data) {
            current = data;

            const expired =
                data.expired && data.status !== 'expired'
                    ? ' (' + messages.expired + ')'
                    : '';
            const state = data.status_label + ' / ' + data.process_label + expired;
            const owner = (data.id ?? messages.unknown) + ' / ' + data.type_label;
            const worker =
                (data.host ?? messages.unknown) + ' / ' + (data.pid ?? messages.unknown);

            $('#__xe-operation-owner').text(owner);
            $('#__xe-operation-state').attr('data-state', data.status).text(state);
            $('#__xe-operation-worker').text(worker);
            $('#__xe-operation-elapsed').text(data.elapsed_seconds ?? messages.unknown);

            const hint = data.status === 'interrupted' ? messages.interruptedHint : messages.noError;
            $('#__xe-operation-error').text(data.last_error || hint);
            $('#__xe-operation-reason').text(
                data.recovery_reason || messages.recoverable
            );

            displayFailure(data.error);

            $('#__xe-operation-recover').prop('disabled', busy || !data.recoverable);
            $('#__xe-operation-retry')
                .prop('hidden', !data.retry_url)
                .attr('href', data.retry_url || '');
            $('#__xe-operation-retry-reason').text(data.retry_reason || '');

            $('#__xe-operation-log pre').text(data.log || '');
            $('#__xe-operation-log-error').text(
                data.log_error || (data.log_truncated ? messages.logTruncated : '')
            );
        }

        function showProgressError(message) {
            $('#__xe-operation-network')
                .prop('hidden', false)
                .text(message);
            $('#__xe-operation-retry').prop('hidden', true);
            $('#__xe-operation-retry-reason, #__xe-operation-reason').text('');
            displayFailure(null);
        }

        function refresh() {
            if (busy) {
                return;
            }

            clearTimeout(timer);
            busy = true;
            $('#__xe-operation-refresh, #__xe-operation-recover').prop(
                'disabled',
                true
            );

            $.ajax({
                url: progressUrl,
                dataType: 'json',
                headers: {Accept: 'application/json'},
                timeout: 15000,
            })
                .done(function (response) {
                    const currentProgress = response?.data;

                    if (!currentProgress?.status || typeof currentProgress.recoverable !== 'boolean') {
                        showProgressError(messages.unexpectedProgress);
                        return;
                    }

                    $('#__xe-operation-network')
                        .prop('hidden', true)
                        .text('');
                    display(currentProgress);

                    if (currentProgress.succeed === true && currentProgress.redirect) {
                        location.assign(currentProgress.redirect);
                    }
                })
                .fail(function () {
                    showProgressError(messages.progressFailed);
                })
                .always(function () {
                    busy = false;

                    const networkError = !$('#__xe-operation-network').prop('hidden');

                    $('#__xe-operation-refresh').prop('disabled', false);
                    $('#__xe-operation-recover').prop(
                        'disabled',
                        !current.recoverable || networkError
                    );
                    timer = setTimeout(refresh, 3000);
                });
        }

        $('#__xe-operation-refresh').on('click', refresh);

        $('#__xe-operation-show-log').on('click', function () {
            const log = $('#__xe-operation-log');

            log.prop('hidden', !log.prop('hidden'));
        });

        $('#__xe-operation-recover').on('click', function () {
            if (busy || !current.recoverable) {
                return;
            }

            const confirmation = messages.confirmRecovery.replace(
                ':id',
                () => current.id
            );

            if (!window.confirm(confirmation)) {
                return;
            }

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
                    const backup = messages.backup.replace(
                        ':backup',
                        () => response.backup
                    );

                    $('#__xe-operation-result')
                        .prop('hidden', false)
                        .text(response.message + ' ' + backup);
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message;

                    $('#__xe-operation-result')
                        .prop('hidden', false)
                        .text(message || messages.recoveryUnconfirmed);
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
