@php
    /**
     * @var array{
     *     serverSoftware: mixed,
     *     phpVersion: string|false,
     *     debugMode: string,
     *     cacheDriver: mixed,
     *     documentRoot: mixed,
     *     maintenanceMode: bool,
     *     timeZone: mixed
     * } $viewData
     */
@endphp

<div class="panel">
    <div class="panel-heading">
        <h3>
            System Info
        </h3>
    </div>
    <div class="panel-body">
        <ul>
            <li>
                WebServer : {{ $viewData['serverSoftware'] }}
            </li>
            <li>
                PHP Version : {{ $viewData['phpVersion'] }}
            </li>
            <li>
                Debug Mode : {{ $viewData['debugMode'] }}
            </li>
            <li>
                Cache Driver : {{ $viewData['cacheDriver'] }}
            </li>
            <li style="overflow-wrap: anywhere">
                Document Root : {{ $viewData['documentRoot'] }}
            </li>
            <li>
                Maintenance : {{ $viewData['maintenanceMode'] ? 'On' : 'Off' }}
            </li>
            <li>
                TimeZone : {{ $viewData['timeZone'] }}
            </li>
        </ul>
    </div>
</div>
