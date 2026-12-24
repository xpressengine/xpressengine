@php
    use Illuminate\Support\Js;

    /**
     * @var array<string, array{
     *     bytes: array<string, int|float>,
     *     count: array<string, int|float>,
     *     total: array{
     *         bytes: int|float,
     *         count: int|float
     *     }
     * }> $list
     *
     * @var int|float $siteTotalBytes
     *
     * @var array{
     *     total: int|float,
     *     free: int|float,
     *     used: int|float,
     *     percentage: int|float
     * } $systemDisk
     *
     * @var string $widgetUuid
     * @var string $disk
     *
     * @var array{
     *     bytes: array<string, int|float>,
     *     count: array<string, int|float>,
     *     total: array{
     *         bytes: int|float,
     *         count: int|float
     *     }
     * } $value
     *
     * @var string $mime
     * @var int|float $size
     */

    $widgetUuid = uniqid('storage_');
@endphp

@php
    XeFrontend::html('storage_space_widget_style')
        ->content('
<style>
    .xe-storage-panel {
        border: 1px solid #d4d4d4;
        border-radius: 3px;
        background: #ffffff;
        overflow: hidden;
        margin-bottom: 20px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    .xe-storage-panel.xe-storage-empty {
        border: none;
    }

    .xe-storage-heading {
        background: transparent;
        border-bottom: 1px solid #f1f5f9;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .xe-storage-title {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .xe-storage-body-empty {
        padding: 48px 24px;
        text-align: center;
        color: #94a3b8;
        font-size: 14px;
    }

    .xe-storage-header-wrapper {
        display: flex;
        width: 100%;
        flex-direction: row;
    }

    .xe-storage-header-meta {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .xe-storage-subtitle {
        margin: 4px 0 0 0;
        font-size: 13px;
        color: #64748b;
    }

    .xe-storage-body {
        padding: 24px 24px 12px 24px;
    }

    .xe-storage-chart-container {
        width: 100%;
        height: 260px;
    }

    .xe-storage-detail-section {
        border-top: 1px solid #f1f5f9;
        padding: 24px 0;
        box-sizing: border-box;
    }

    .xe-storage-section-title {
        margin: 0 0 16px 0;
        font-size: 15px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .xe-storage-table-responsive {
        overflow-x: auto;
    }

    .xe-storage-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 12px;
        min-width: 500px;
    }

    .xe-storage-table thead tr {
        border-bottom: 2px solid #f1f5f9;
    }

    .xe-storage-table th {
        padding: 8px 8px;
        color: #64748b;
        font-weight: 600;
    }

    .xe-storage-table th.xe-align-right {
        text-align: right;
    }

    .xe-storage-table th.xe-col-count {
        width: 100px;
    }

    .xe-storage-table th.xe-col-size {
        width: 120px;
    }

    .xe-storage-table th.xe-col-ratio {
        width: 100px;
    }

    .xe-storage-table tbody tr {
        border-bottom: 1px solid #f8fafc;
        transition: background 0.15s ease;
    }

    .xe-storage-table tbody tr:hover {
        background: #f8fafc;
    }

    .xe-storage-table td {
        padding: 8px 8px;
        vertical-align: middle;
    }

    .xe-storage-table td.xe-col-mime {
        font-weight: 600;
        color: #334155;
    }

    .xe-storage-table td.xe-col-count {
        text-align: right;
        color: #475569;
    }

    .xe-storage-table td.xe-col-size {
        text-align: right;
        font-weight: 500;
        color: #334155;
    }

    .xe-storage-table td.xe-col-ratio {
        text-align: right;
        color: #64748b;
        font-weight: 600;
    }

    .xe-storage-server-info {
        border-radius: 6px;
        padding: 24px 20px;
    }

    .xe-storage-server-title {
        margin: 0 0 12px 0;
        font-size: 14px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .xe-storage-stats-row {
        display: flex;
        gap: 20px;
        font-size: 13px;
        margin-bottom: 12px;
        color: #475569;
    }

    .xe-storage-stat-col {
        flex: 1;
    }

    .xe-storage-stat-label {
        display: block;
        font-size: 11px;
        color: #64748b;
        margin-bottom: 2px;
    }

    .xe-storage-stat-value {
        font-size: 15px;
    }

    .xe-storage-stat-value.xe-val-site {
        color: #64748B;
    }

    .xe-storage-stat-value.xe-val-used {
        color: #64748B;
    }

    .xe-storage-stat-value.xe-val-free {
        color: #64748B;
    }

    .xe-storage-stat-value.xe-val-percentage {
        color: #345BD9;
    }
    .progress.xe-storage-progress-wrapper {
        background-color: #e2e8f0;
        height: 8px;
        border-radius: 4px;
        margin: 0;
        box-shadow: none;
        overflow: hidden;
    }
    .progress-bar.xe-storage-progress-bar {
        background-color: #345BD9;
        box-shadow: none;
    }
</style>
')
        ->appendTo('head')
        ->load();
@endphp

@if (sizeof($list) == 0)
    <div class="panel xe-storage-panel xe-storage-empty">
        <div class="panel-heading xe-storage-heading">
            <h3 class="xe-storage-title">
                Storage 사용량
            </h3>
        </div>
        <div class="panel-body xe-storage-body-empty">
            {{ xe_trans('xe::msgNoUploadFiles') }}
        </div>
    </div>
@else
    @foreach ($list as $disk => $value)
        <div class="panel xe-storage-panel">
            <div class="panel-heading xe-storage-heading">
                <div class="xe-storage-header-wrapper">
                    <div class="xe-storage-header-meta">
                        <h3 class="xe-storage-title">
                            저장공간
                        </h3>
                        <p class="xe-storage-subtitle">
                            총 {{ bytes($value['total']['bytes']) }} /
                            {{ number_format($value['total']['count']) }}개 파일
                        </p>
                    </div>
                    <div>
                        <a
                                href="{{ route('settings.mediaLibrary.contents') }}"
                                class="btn btn-default"
                        >
                            더보기
                        </a>
                    </div>
                </div>
            </div>

            <div class="panel-body xe-storage-body">
                <div
                        id="storage-chart-{{ $widgetUuid }}-{{ $disk }}"
                        class="xe-storage-chart-container"
                ></div>
            </div>

            <div class="xe-storage-detail-section">
                <div class="xe-storage-server-info">
                    <h4 class="xe-storage-server-title">
                        전체 용량
                    </h4>
                    <div class="xe-storage-stats-row">
                        <div class="xe-storage-stat-col">
                            <span class="xe-storage-stat-label">
                                웹사이트 사용량
                            </span>
                            <strong
                                    class="xe-storage-stat-value xe-val-site"
                            >
                                {{ bytes($siteTotalBytes) }}
                            </strong>
                        </div>
                        <div class="xe-storage-stat-col">
                            <span class="xe-storage-stat-label">
                                전체 사용 중
                            </span>
                            <strong
                                    class="xe-storage-stat-value xe-val-used"
                            >
                                {{ bytes($systemDisk['used']) }}
                            </strong>
                        </div>
                        <div class="xe-storage-stat-col">
                            <span class="xe-storage-stat-label">
                                여유 용량
                            </span>
                            <strong
                                    class="xe-storage-stat-value xe-val-free"
                            >
                                {{ bytes($systemDisk['free']) }}
                            </strong>
                        </div>
                        <div class="xe-storage-stat-col">
                            <span class="xe-storage-stat-label">
                                사용률
                            </span>
                            <strong
                                    class="xe-storage-stat-value xe-val-percentage"
                            >
                                {{ sprintf('%.2f', $systemDisk['percentage']) }}%
                            </strong>
                        </div>

                    </div>
                    <div class="progress xe-storage-progress-wrapper">
                        <div
                                class="progress-bar xe-storage-progress-bar"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                @style(['width: '.e($systemDisk['percentage']).'%'])
                        >
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif

<script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>

<script>
    jQuery(function() {
        function formatBytes(bytes, decimals) {
            if (typeof decimals === 'undefined') decimals = 2;
            if (!+bytes) return '0 Bytes';
            var k = 1024;
            var dm = decimals < 0 ? 0 : decimals;
            var sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        @foreach($list as $disk => $value)
            (function() {
                var chartDom = document.getElementById({{ Js::from('storage-chart-' . $widgetUuid . '-' . $disk) }});
                if (!chartDom) return;

                var myChart = echarts.init(chartDom);
                var chartData = [];
                var siteBytes = 0;

                @foreach($value['bytes'] as $mime => $size)
                    chartData.push({
                        name: {{ Js::from($mime) }},
                        value: {{ $size }}
                    });
                    siteBytes += {{ $size }};
                @endforeach
                var systemUsed = {{ $systemDisk['used'] }};
                var otherBytes = systemUsed - siteBytes;
                if (otherBytes < 0) otherBytes = 0;
                chartData.push({
                    name: "기타 서버 데이터",
                    value: otherBytes,
                    itemStyle: {
                        color: '#64748b'
                    }
                });
                var freeBytes = {{ $systemDisk['free'] }};
                chartData.push({
                    name: "여유 용량",
                    value: freeBytes,
                    itemStyle: {
                        color: '#345BD9'
                    }
                });

                var option = {
                    tooltip: {
                        trigger: 'item',
                        formatter: function(params) {
                            return params.marker + ' ' + params.name + '<br/><b>' + formatBytes(params.value) + '</b> (' + params.percent + '%)';
                        },
                        backgroundColor: '#ffffff',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        padding: [10, 14],
                        textStyle: {
                            color: '#1e293b',
                            fontSize: 12
                        },
                        extraCssText: 'box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06); border-radius: 6px;'
                    },
                    legend: {
                        orient: 'horizontal',
                        bottom: '0%',
                        textStyle: {
                            color: '#64748b',
                            fontSize: 11,
                            fontFamily: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
                        }
                    },
                    series: [
                        {
                            name: 'Storage Size',
                            type: 'pie',
                            radius: ['35%', '65%'],
                            center: ['50%', '42%'],
                            avoidLabelOverlap: false,
                            itemStyle: {
                                borderRadius: 4,
                                borderColor: '#fff',
                                borderWidth: 2
                            },
                            label: {
                                show: false,
                                position: 'center'
                            },
                            emphasis: {
                                label: {
                                    show: true,
                                    fontSize: 14,
                                    fontWeight: 'bold',
                                    formatter: function(params) {
                                        return formatBytes(params.value);
                                    }
                                }
                            },
                            labelLine: {
                                show: false
                            },
                            data: chartData
                        }
                    ],
                    color: ['#6366f1', '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899']
                };

                myChart.setOption(option);

                window.addEventListener('resize', function() {
                    myChart.resize();
                });
            })();
        @endforeach
    });
</script>
