@php
    use Illuminate\Support\Js;

    /**
     * @var array{
     *     dates: list<string>,
     *     chartData: list<int>,
     *     totalNewUsers: int,
     *     latestUsers: \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\User>
     * } $viewData
     *
     * @var string $widgetUuid
     * @var \Xpressengine\User\Models\User $user
     * @var string $editUrl
     */

    $widgetUuid = uniqid('users_');
@endphp

@php
    XeFrontend::html('user_info_widget_style')
        ->content(
            '
<style>
    .xe-userinfo-panel {
        border: 1px solid #d4d4d4;
        border-radius: 3px;
        background: #ffffff;
        overflow: hidden;
        margin-bottom: 20px;
    }
    .xe-userinfo-heading {
        background: transparent;
        border-bottom: 1px solid #f1f5f9;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .xe-userinfo-header-wrapper {
        display: flex;
        width: 100%;
        flex-direction: row;
    }
    .xe-userinfo-header-meta {
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .xe-userinfo-title {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .xe-userinfo-subtitle {
        margin: 4px 0 0 0;
        font-size: 13px;
        color: #64748b;
    }
    .xe-userinfo-body {
        padding: 24px 24px 12px 24px;
    }
    .xe-userinfo-chart-container {
        width: 100%;
        height: 230px;
    }
    .xe-userinfo-detail-section {
        border-top: 1px solid #f1f5f9;
        padding: 24px;
    }
    .xe-userinfo-section-title {
        margin: 0 0 16px 0;
        font-size: 15px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .xe-userinfo-body-empty {
        text-align: center;
        padding: 32px 0;
        color: #94a3b8;
        font-size: 14px;
    }
    .xe-userinfo-table-responsive {
        overflow-x: auto;
    }
    .xe-userinfo-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 13px;
    }
    .xe-userinfo-table thead tr {
        border-bottom: 2px solid #f1f5f9;
    }
    .xe-userinfo-table th {
        padding: 10px 8px;
        color: #64748b;
        font-weight: 600;
    }
    .xe-userinfo-table th.xe-col-profile {
        width: 60px;
    }
    .xe-userinfo-table th.xe-col-date {
        text-align: right;
        width: 130px;
    }
    .xe-userinfo-table tbody tr {
        border-bottom: 1px solid #f8fafc;
        transition: background 0.15s ease;
        cursor: pointer;
    }
    .xe-userinfo-table tbody tr:hover {
        background: #f8fafc;
    }
    .xe-userinfo-table td {
        padding: 10px 8px;
        vertical-align: middle;
    }
    .xe-userinfo-profile-link {
        display: block;
        width: fit-content;
    }
    .xe-userinfo-profile-img {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        display: block;
    }
    .xe-userinfo-table td.xe-col-name {
        font-weight: 600;
    }
    .xe-userinfo-name-link {
        text-decoration: none;
        color: #334155;
        transition: color 0.15s;
    }
    .xe-userinfo-name-link:hover {
        color: #6366f1;
    }
    .xe-userinfo-email-link {
        text-decoration: none;
        color: #64748b;
    }
    .xe-userinfo-table td.xe-col-date {
        color: #64748b;
        text-align: right;
    }
    .xe-userinfo-tooltip-container {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .xe-userinfo-tooltip-title {
        color: #64748b;
        font-size: 11px;
        font-weight: 500;
        display: block;
        margin-bottom: 4px;
    }
    .xe-userinfo-tooltip-body {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .xe-userinfo-tooltip-marker {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #345BD9;
    }
    .xe-userinfo-tooltip-value {
        font-weight: 700;
        font-size: 14px;
        color: #000;
    }
</style>
',
        )
        ->appendTo('head')
        ->load();
@endphp

<div class="panel xe-userinfo-panel">
    <div class="panel-heading xe-userinfo-heading">
        <div class="xe-userinfo-header-wrapper">
            <div class="xe-userinfo-header-meta">
                <h3 class="xe-userinfo-title">
                    회원가입 사용자 수
                </h3>
                <p class="xe-userinfo-subtitle">
                    지난 30일 동안의 신규 가입자 추이 (총
                    {{ number_format($viewData['totalNewUsers']) }}명)
                </p>
            </div>
            <div>
                <a href="{{ route('settings.user.index') }}" class="btn btn-default">
                    더보기
                </a>
            </div>
        </div>
    </div>

    <div class="panel-body xe-userinfo-body">
        <div
                id="new-users-chart-{{ $widgetUuid }}"
                class="xe-userinfo-chart-container"
        ></div>
    </div>

    <div class="xe-userinfo-detail-section">
        <h4 class="xe-userinfo-section-title">
            최근 가입 회원 목록
        </h4>

        @if ($viewData['latestUsers']->isEmpty())
            <div class="xe-userinfo-body-empty">
                최근 한 달간 가입한 회원이 없습니다.
            </div>
        @else
            <div class="xe-userinfo-table-responsive">
                <table class="xe-userinfo-table">
                    <thead>
                        <tr>
                            <th class="xe-col-profile">
                                프로필
                            </th>
                            <th>
                                이름
                            </th>
                            <th>
                                이메일 주소
                            </th>
                            <th class="xe-col-date">
                                가입일
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($viewData['latestUsers'] as $user)
                            @php
                                $editUrl = route('settings.user.edit', ['id' => $user->id]);
                            @endphp

                            <tr>
                                <td>
                                    <a href="{{ $editUrl }}" class="xe-userinfo-profile-link">
                                        <img
                                                src="{{ $user->getProfileImage() }}"
                                                alt="profile"
                                                class="xe-userinfo-profile-img"
                                        />
                                    </a>
                                </td>

                                <td class="xe-col-name">
                                    <a href="{{ $editUrl }}" class="xe-userinfo-name-link">
                                        {{ $user->getDisplayName() }}
                                    </a>
                                </td>

                                <td>
                                    <a href="{{ $editUrl }}" class="xe-userinfo-email-link">
                                        {{ $user->email }}
                                    </a>
                                </td>

                                <td class="xe-col-date">
                                    {{ $user->created_at ? $user->created_at->format('Y-m-d H:i') : '-' }}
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
        var chartDom = document.getElementById({{ Js::from('new-users-chart-' . $widgetUuid) }});
        var myChart = echarts.init(chartDom);
        var option;

        var dates = {{ Js::from($viewData['dates']) }};
        var counts = {{ Js::from($viewData['chartData']) }};

        option = {
            tooltip: {
                trigger: 'axis',
                backgroundColor: '#ffffff',
                borderColor: '#e2e8f0',
                borderWidth: 1,
                padding: [10, 14],
                extraCssText:
                    'box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06); border-radius: 6px;',
                textStyle: {
                    color: '#1e293b',
                    fontSize: 12,
                    fontFamily:
                        "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
                },
                formatter: function (params) {
                    var param = params[0];
                    return (
                        '<div class="xe-userinfo-tooltip-container">' +
                        '<span class="xe-userinfo-tooltip-title">' +
                        $('<div>').text(param.name).html() +
                        '</span>' +
                        '<div class="xe-userinfo-tooltip-body">' +
                        '<span class="xe-userinfo-tooltip-marker"></span>' +
                        '<span class="xe-userinfo-tooltip-value">' +
                        Number(param.value).toLocaleString() +
                        '명</span>' +
                        '</div></div>'
                    );
                },
                axisPointer: {
                    type: 'line',
                    lineStyle: {
                        color: '#345BD9',
                        width: 1.5,
                        type: 'solid',
                        opacity: 0.3,
                    },
                },
            },
            grid: {
                top: '0%',
                left: '0%',
                right: '0%',
                bottom: '0%',
                containLabel: true,
            },
            xAxis: {
                type: 'category',
                boundaryGap: false,
                data: dates,
                axisLine: {
                    show: false,
                },
                axisTick: {
                    show: false,
                },
                axisLabel: {
                    color: '#64748b',
                    fontSize: 11,
                    fontFamily:
                        "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
                    margin: 12,
                    formatter: function (value) {
                        var parts = value.split('-');
                        if (parts.length === 3) {
                            return parts[1] + '/' + parts[2];
                        }

                        return value;
                    },
                },
            },
            yAxis: {
                type: 'value',
                axisLine: {
                    show: false,
                },
                axisTick: {
                    show: false,
                },
                splitLine: {
                    lineStyle: {
                        color: 'transparent',
                        type: 'solid',
                    },
                },
                axisLabel: {
                    color: '#64748b',
                    fontSize: 11,
                    fontFamily:
                        "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
                    margin: 12,
                    precision: 0,
                },
            },
            series: [
                {
                    name: '가입자 수',
                    type: 'line',
                    smooth: false,
                    showSymbol: false,
                    data: counts,
                    itemStyle: {
                        color: '#345BD9',
                    },
                    lineStyle: {
                        width: 2,
                        color: '#345BD9',
                    },
                    areaStyle: {
                        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                            {
                                offset: 0,
                                color: 'rgba(52,91,217,0.2)',
                            },
                            {
                                offset: 1,
                                color: 'rgba(52,91,217,0)',
                            },
                        ]),
                    },
                    emphasis: {
                        disabled: false,
                        focus: 'none',
                        itemStyle: {
                            color: '#345BD9',
                            borderColor: '#ffffff',
                            borderWidth: 3,
                            shadowColor: 'rgba(0, 0, 0, 0.15)',
                            shadowBlur: 5,
                        },
                    },
                },
            ],
        };

        myChart.setOption(option);

        window.addEventListener('resize', function () {
            myChart.resize();
        });
    });
</script>
