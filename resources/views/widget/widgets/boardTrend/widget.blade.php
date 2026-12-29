@php
    use Illuminate\Support\Js;
    use Xpressengine\User\Models\Guest;

    /**
     * @var array{
     *     list: \Illuminate\Support\Collection<int, \Xpressengine\Plugins\Board\Models\Board>,
     *     trends: array<string, list<int|float>>,
     *     dates: list<string>
     * } $viewData
     *
     * @var string $widgetUuid
     * @var string $defaultProfileImage
     * @var \Xpressengine\Plugins\Board\Models\Board $item
     * @var string $profileImage
     * @var string $writerName
     * @var \Xpressengine\Config\ConfigEntity $boardConfig
     * @var string $url
     */

    $widgetUuid = uniqid('widget_');
    $defaultProfileImage = (new Guest())->getProfileImage();
@endphp

@php
    XeFrontend::html('board_trend_widget_style')
        ->content('
<style>
    .xe-board-trend-panel {
        border: 1px solid #d4d4d4;
        border-radius: 3px;
        background: #ffffff;
        overflow: hidden;
        margin-bottom: 20px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    .xe-board-trend-heading {
        background: transparent;
        border-bottom: 1px solid #f1f5f9;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .xe-board-trend-header-wrapper {
        display: flex;
        width: 100%;
        flex-direction: row;
    }

    .xe-board-trend-header-meta {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .xe-board-trend-title {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .xe-board-trend-subtitle {
        margin: 4px 0 0 0;
        font-size: 13px;
        color: #64748b;
    }

    .xe-board-trend-body {
        padding: 24px 0 0 0;
    }

    .xe-board-trend-body-empty {
        text-align: center;
        padding: 32px 0;
        color: #94a3b8;
        font-size: 13px;
    }

    .xe-board-trend-table-responsive {
        overflow-x: auto;
    }

    .xe-board-trend-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 12px;
    }

    .xe-board-trend-table thead tr {
        border-bottom: 2px solid #f1f5f9;
    }

    .xe-board-trend-table th {
        padding: 8px 8px;
        color: #64748b;
        font-weight: 600;
    }

    .xe-board-trend-table th.xe-col-profile {
        padding: 8px 8px 8px 24px;
        width: 75px;
    }

    .xe-board-trend-table th.xe-col-views {
        width: 100px;
        text-align: center;
    }

    .xe-board-trend-table th.xe-col-date {
        padding: 8px 24px 8px 8px;
        width: 110px;
        text-align: right;
    }

    .xe-board-trend-table tbody tr {
        border-bottom: 1px solid #f8fafc;
        transition: background 0.15s ease;
    }

    .xe-board-trend-table tbody tr:hover {
        background: #f8fafc;
    }

    .xe-board-trend-table td {
        padding: 8px 8px;
        vertical-align: middle;
    }

    .xe-board-trend-table td.xe-col-profile {
        padding: 8px 8px 8px 24px;
    }

    .xe-profile-image {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        display: block;
    }

    .xe-board-trend-table td.xe-col-title {
        font-weight: 500;
        max-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .xe-title-link {
        text-decoration: none;
        color: #1e293b;
        transition: color 0.15s;
    }

    .xe-title-link:hover {
        color: #6366f1;
    }

    .xe-board-trend-table td.xe-col-views {
        text-align: center;
    }

    .xe-chart-wrapper {
        display: inline-block;
        vertical-align: middle;
    }

    .xe-chart-dom {
        width: 80px;
        height: 20px;
    }

    .xe-board-trend-table td.xe-col-date {
        padding: 8px 24px 8px 8px;
        color: #64748b;
        text-align: right;
    }
</style>
')
        ->appendTo('head')
        ->load();
@endphp

<div class="panel xe-board-trend-panel">
    <div class="panel-heading xe-board-trend-heading">
        <div class="xe-board-trend-header-wrapper">
            <div class="xe-board-trend-header-meta">
                <h3 class="xe-board-trend-title">
                    게시글 트렌드
                </h3>
                <p class="xe-board-trend-subtitle">
                    최근 작성된 게시물 추이
                </p>
            </div>

            <div>
                <a
                        href="{{ url(config('xe.routing.settingsPrefix') . '/module/board@board/docs') }}"
                        class="btn btn-default"
                >
                    더보기
                </a>
            </div>
        </div>
    </div>
    <div class="panel-body xe-board-trend-body">
        @if ($viewData['list']->isEmpty())
            <div class="xe-board-trend-body-empty">
                작성된 게시글이 없습니다.
            </div>
        @else
            <div class="xe-board-trend-table-responsive">
                <table class="xe-board-trend-table">
                    <thead>
                        <tr>
                            <th class="xe-col-profile">
                                프로필
                            </th>
                            <th>
                                글제목
                            </th>
                            <th class="xe-col-views">
                                조회수
                            </th>
                            <th class="xe-col-date">
                                작성일
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($viewData['list'] as $item)
                            @php
                                $profileImage = $item->user
                                    ? $item->user->getProfileImage()
                                    : $defaultProfileImage;

                                $writerName = $item->getDisplayWriterName();
                                $boardConfig = app('xe.board.config')->get($item->instance_id);
                                $url = app('xe.board.url')->getShow($item, [], $boardConfig);
                            @endphp

                            <tr>
                                <td class="xe-col-profile">
                                    <img
                                            src="{{ $profileImage }}"
                                            alt="profile"
                                            title="{{ $writerName }}"
                                            class="xe-profile-image"
                                    />
                                </td>

                                <td class="xe-col-title">
                                    <a
                                            href="{{ $url }}"
                                            title="{{ $item->title }}"
                                            class="xe-title-link"
                                    >
                                        {{ $item->title }}
                                    </a>
                                </td>

                                <td class="xe-col-views">
                                    <div class="xe-chart-wrapper">
                                        <div
                                                id="trend-chart-{{ $widgetUuid }}-{{ $item->id }}"
                                                class="xe-chart-dom"
                                        ></div>
                                    </div>
                                </td>

                                <td class="xe-col-date">
                                    {{ $item->created_at ? $item->created_at->format('Y-m-d') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>

<script>
    jQuery(function () {
        var trends = {{ Js::from($viewData['trends']) }};
        var widgetUuid = {{ Js::from($widgetUuid) }};

        Object.keys(trends).forEach(function (postId) {
            var chartDom = document.getElementById(
                'trend-chart-' + widgetUuid + '-' + postId
            );
            if (!chartDom) return;

            var myChart = echarts.init(chartDom);
            var option = {
                xAxis: {
                    type: 'category',
                    show: false,
                },
                yAxis: {
                    type: 'value',
                    show: false,
                },
                grid: {
                    left: 0,
                    right: 0,
                    top: 2,
                    bottom: 2,
                },
                series: [
                    {
                        data: trends[postId],
                        type: 'bar',
                        barWidth: '60%',
                        itemStyle: {
                            color: '#345BD9',
                            borderRadius: [1, 1, 0, 0],
                        },
                    },
                ],
                tooltip: {
                    trigger: 'axis',
                    formatter: function (params) {
                        return params[0].value + ' views';
                    },
                    backgroundColor: '#1e293b',
                    borderColor: '#334155',
                    borderWidth: 1,
                    textStyle: {
                        color: '#ffffff',
                        fontSize: 10,
                    },
                    padding: [4, 8],
                    extraCssText:
                        'box-shadow: 0 2px 8px rgba(0,0,0,0.15); border-radius: 4px;',
                },
            };

            myChart.setOption(option);
        });
    });
</script>
