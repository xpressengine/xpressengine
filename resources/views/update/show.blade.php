@php
    /**
     * @var bool $available
     */
    /**
     * @var string $coreStatus
     */
    /**
     * @var string|null $installedVersion
     */
    /**
     * @var bool $localUpdateAvailable
     */
    /**
     * @var string|null $latest
     */
    /**
     * @var array<array-key, \Xpressengine\Plugin\PluginEntity>|null $plugins
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::updates') }}
    </h2>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel-group">
                @if (!$available)
                    <div class="alert alert-danger" role="alert">
                        {!! xe_trans('xe::iniOptionOff', ['option' => '<code>allow_url_fopen</code>']) !!}
                        {!! xe_trans('xe::turnOnIniOptionForUpdate', ['option' => '<code>allow_url_fopen</code>']) !!}
                    </div>
                @endif

                @if ($coreStatus === 'conflict')
                    @include('update.case.conflict')
                @elseif ($coreStatus === 'stale' || $coreStatus === 'unavailable')
                    <h3>
                        {{ xe_trans('xe::coreReleaseCheck') }}
                    </h3>
                    <div class="panel">
                        <div class="panel-body">
                            <p><strong>{{ xe_trans('xe::currentInstalledVersion') }} :
                                    {{ $installedVersion }}</strong></p>
                            <p><strong>{{ xe_trans('xe::downloadedVersion') }} :
                                    {{ __XE_VERSION__ }}</strong></p>
                            <p class="help-block">
                                @if ($coreStatus === 'stale')
                                    {{ xe_trans('xe::coreReleaseIndexBehind', ['version' => $latest]) }}
                                @else
                                    {{ xe_trans('xe::coreReleaseCheckFailed') }}
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($localUpdateAvailable)
                        @include('update.case.updatable')
                    @endif
                @elseif ($coreStatus === 'latest')
                    @include('update.case.latest')
                @else
                    @include('update.case.updatable')
                @endif

                @if ($plugins === null)
                    <h3>
                        {{ xe_trans('xe::updatePlugin') }}
                    </h3>
                    <p class="help-block">
                        {{ xe_trans('xe::pluginReleaseCheckFailed') }}
                    </p>
                @else
                    @include('update.plugin.index')
                @endif

            </div>
        </div>
    </div>
</div>
