@php
    /**
     * @var string $installedVersion
     * @var array<int, string> $updatables
     * @var bool $localUpdateAvailable
     * @var mixed $useCoreWebUpdate
     * @var \Xpressengine\Foundation\Operations\CoreOperation $operation
     */
@endphp

@section('updateDescription')
    <p class="help-block">
        {{ xe_trans('xe::availableUpdatedCoreVersion') }}<br>
        {{ xe_trans('xe::takeUpSeveralMinutes') }}
        {{ xe_trans('xe::beMaintenanceModeWhileUpdating') }}<br>
        {{ xe_trans('xe::returnToNormalWhenUpdateComplete') }}<br>
    </p>
@endsection
<h3>
    {{ xe_trans('xe::availableUpdatedCoreVersion') }}
</h3>
<div class="panel">
    <div class="panel-body">
        <form action="{{ route('settings.coreupdate.update') }}" method="POST">
            @csrf
            @method('put')
            @if ($updatables === [])
                <p>
                    <strong>
                        {{ xe_trans('xe::currentInstalledVersion') }}:
                        {{ $installedVersion }}
                    </strong>
                    <br>
                    <strong>
                        {{ xe_trans('xe::downloadedVersion') }}: {{ __XE_VERSION__ }}
                    </strong>
                </p>

                @yield('updateDescription')

                <div class="checkbox">
                    <label>
                        <input
                                type="checkbox"
                                name="skip-composer"
                                value="Y"
                        />
                        <code>composer update</code> {{ xe_trans('xe::doNotRun') }}

                        <small>
                            - {{ xe_trans('xe::checkIfAlreadyRunComposer') }}
                        </small>
                    </label>
                </div>
            @else
                <p>
                    <strong>
                        {{ xe_trans('xe::currentInstalledVersion') }} :
                        {{ $installedVersion }}
                    </strong>
                    <br>
                    <strong>
                        {{ xe_trans('xe::updateVersion') }} :
                        <select name="version">
                            @foreach (array_reverse($updatables) as $updatable)
                                <option value="{{ $updatable }}">
                                    {{ $updatable }}
                                </option>
                            @endforeach
                        </select>
                        @if ($localUpdateAvailable)
                            <span>
                                ({{ xe_trans('xe::downloadedVersion') }} :
                                {{ __XE_VERSION__ }})
                            </span>
                        @endif
                    </strong>
                </p>

                @yield('updateDescription')

                @if ($localUpdateAvailable)
                    <div class="checkbox">
                        <label>
                            <input
                                    type="checkbox"
                                    name="skip-download"
                                    value="Y"
                            />
                            {{ xe_trans('xe::download') }} {{ xe_trans('xe::doNotRun') }}

                            <small>
                                -
                                {{ xe_trans('xe::checkIfFinalizingUpdateToDownloadedVersion') }}
                            </small>
                        </label>
                    </div>
                    <div
                            class="checkbox"
                            id="__checkbox-composer"
                            style="display: none;"
                    >
                        <label>
                            <input
                                    type="checkbox"
                                    name="skip-composer"
                                    value="Y"
                            />
                            <code>composer update</code> {{ xe_trans('xe::doNotRun') }}

                            <small>
                                - {{ xe_trans('xe::checkIfAlreadyRunComposer') }}
                            </small>
                        </label>
                    </div>

                    <script>
                        jQuery(function ($) {
                            $('input[name="skip-download"]')
                                .on('change', function () {
                                    const skipDownload = this.checked;
                                    const $composerOptions = $('#__checkbox-composer');

                                    if (skipDownload) {
                                        $composerOptions.slideDown();
                                    } else {
                                        $composerOptions.slideUp();
                                    }

                                    $('select[name="version"]').prop('disabled', skipDownload);
                                })
                                .triggerHandler('change');
                        });
                    </script>
                @endif
            @endif

            @if ($useCoreWebUpdate == true)
                <button type="submit" class="xe-btn xe-btn-primary xe-btn-lg">
                    {{ xe_trans('xe::updateNow') }}
                </button>
            @else
                <hr />
                <p class="help-block">
                    {!! xe_trans('xe::adminSiteDisableCoreWebUpdate') !!} <br />
                    {!! xe_trans('xe::developerSetupDisableCoreWebUpdate') !!} <br />
                    {!! xe_trans('xe::findOutDisableCoreWebUpdate', [
                        'option' => '<code>use_core_web_update</code>',
                    ]) !!}
                </p>
                <div class="checkbox">
                    <label>
                        <input
                                type="checkbox"
                                name="use_core_web_update"
                                value="Y"
                        />
                        <code>force run</code>
                        <small>
                            - {!! xe_trans('xe::checkHereForceCoreWebUpdate') !!}
                        </small>
                    </label>
                </div>
                <button
                        class="xe-btn xe-btn-disable xe-btn-lg"
                        id="btn-core-update"
                        disabled="disabled"
                >
                    {{ xe_trans('xe::updateNow') }}
                </button>

                <script>
                    jQuery(function ($) {
                        $('input[name="use_core_web_update"]').on('change', function () {
                            const allowUpdate = this.checked;

                            $('#btn-core-update')
                                .prop('disabled', !allowUpdate)
                                .toggleClass('xe-btn-primary', allowUpdate);
                        });
                    });
                </script>
            @endif
        </form>
        @if ($operation->isFailed() || $operation->isExpired())
            <hr>
            <p>
                {{ xe_trans('xe::recentOperation') }}:
                @if ($operation->isFailed())
                    <span class="label label-danger">
                        {{ xe_trans('xe::fail') }}
                    </span>
                @else
                    <span
                            class="label label-danger"
                    >
                        {{ xe_trans('xe::fail') }}({{ xe_trans('xe::timeoutExceeded') }})
                    </span>
                @endif
                {{ $operation->getCompletedAt() }}
                <a
                        class="xe-btn btn-link btn-sm"
                        href="{{ route('settings.operation.index') }}"
                >
                    View operation status and masked
                    log
                </a>
            </p>
        @endif
    </div>
</div>
