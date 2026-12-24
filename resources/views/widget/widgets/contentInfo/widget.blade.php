@php
    /**
     * @var array{
     *     totalDocument: int,
     *     totalUser: int
     * } $viewData
     */
@endphp

<div class="panel">
    <div class="panel-heading">
        <h3>
            Content Info
        </h3>
    </div>
    <div class="panel-body">
        <ul>
            <li>
                Total Document : {{ $viewData['totalDocument'] }}
            </li>
            <li>
                Total User : {{ $viewData['totalUser'] }}
            </li>
        </ul>
    </div>
</div>
