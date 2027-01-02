@php
    use Illuminate\Support\Js;
@endphp
        <!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0, user-scalable=no"
    >
    <title>XE3 - Web installer</title>

    <link
            rel="stylesheet"
            href="{{ asset('assets/core/common/css/xe-common.css') }}"
    >

    <script>
        var xeBaseURL = {{ Js::from(url()->to(null)) }};
    </script>

    <script src="{{ asset('assets/vendor.js') }}"></script>
    <script src="{{ asset('assets/common.js') }}"></script>
    <script src="{{ asset('assets/core/common/js/xe.bundle.js') }}"></script>

    <link
            rel="stylesheet"
            href="{{ asset('assets/core/xe-ui-component/xe-ui-component.css') }}"
    >

    <link
            rel="stylesheet"
            href="{{ asset('assets/core/webinstaller/css/webinstaller.css') }}"
    >
    <link
            rel="stylesheet"
            href="{{ asset('assets/vendor/xeicon/xeicon.min.css') }}"
    >
    <link
            href="https://cdn.jsdelivr.net/gh/sun-typeface/SUIT/fonts/static/woff2/SUIT.css"
            rel="stylesheet"
    >

    <style>
        .xu-form-group__validation {
            margin-top: 4px;
            font-size: 12px;
            color: #ef4444 !important;
            font-weight: 500;
            display: block;
            line-height: 1.4;
            text-align: left;
        }
    </style>
</head>

<body>
<header>
    <div class="header-inner">
        <h1 style="display: inline-flex; align-items: center; height: 70px;">
            <a
                    href="#"
                    style="display: inline-flex; align-items: center;"
            >
                <i
                        class="xi-xpressengine"
                        style="font-size: 40px; margin-right: 8px;"
                ></i>
                <svg
                        xmlns="http://www.w3.org/2000/svg"
                        height="24"
                        viewBox="0 0 575 89"
                        fill="none"
                        style="margin-top:3px"
                >
                    <path
                            fill="#fff"
                            d="m562.558 51.98 9.66 7.084q-3.312 4.14-8.372 6.532-5.061 2.3-10.488 2.3-10.58 0-17.756-6.44-7.084-6.532-7.084-17.02t7.084-16.928q7.175-6.532 17.756-6.532 9.66 0 15.272 6.348 5.704 6.348 5.704 17.112v4.324h-32.016q.828 3.956 3.588 6.348 2.851 2.3 6.808 2.3 5.887 0 9.844-5.428m-20.24-12.604h18.216q.092-3.495-2.392-5.98-2.393-2.484-6.072-2.484-4.325 0-6.9 2.484-2.577 2.484-2.852 5.98M478.91 66.792V22.08h13.248v6.072h.184q1.563-2.945 4.968-5.06 3.404-2.116 8.096-2.116 9.66 0 13.064 5.52 3.495 5.428 3.496 15.64v24.656h-13.8V44.896q0-2.025-.092-3.22 0-1.288-.368-3.128-.369-1.84-1.104-2.852t-2.208-1.748q-1.38-.828-3.404-.828-4.876 0-6.624 3.128-1.656 3.036-1.656 8.28v22.264zM457.035 66.792V22.08h13.8v44.712zm1.196-53.084q-2.3-2.392-2.3-5.704t2.3-5.612Q460.623 0 463.935 0t5.612 2.392q2.392 2.3 2.392 5.612t-2.392 5.704q-2.3 2.3-5.612 2.3t-5.704-2.3M447.662 22.08v40.94q0 12.696-6.532 19.228-6.44 6.624-19.32 6.624-14.26 0-22.448-6.532l7.636-11.408q6.808 5.796 14.536 5.796 6.072 0 9.2-3.036 3.128-2.944 3.128-7.912v-4.324h-.184q-2.208 3.036-5.704 4.508-3.404 1.38-6.9 1.38-9.844 0-15.916-6.44t-6.072-16.652q0-9.384 5.612-16.284 5.704-6.992 14.812-6.992 5.429 0 9.384 2.116 4.048 2.116 5.888 4.876h.184V22.08zm-31.556 14.352q-3.22 3.312-3.22 7.728t3.22 7.728 7.82 3.312 7.82-3.312 3.22-7.728-3.22-7.728-7.82-3.312-7.82 3.312M349.754 66.792V22.08h13.248v6.072h.184q1.565-2.945 4.968-5.06 3.404-2.116 8.096-2.116 9.66 0 13.064 5.52 3.496 5.428 3.496 15.64v24.656h-13.8V44.896q0-2.025-.092-3.22 0-1.288-.368-3.128t-1.104-2.852-2.208-1.748q-1.38-.828-3.404-.828-4.877 0-6.624 3.128-1.656 3.036-1.656 8.28v22.264zM295.944 66.792V1.656h44.252v13.248h-29.9v12.144h28.244v13.248h-28.244v13.248h31.556v13.248zM286.662 26.864l-8.464 8.372q-3.036-3.772-8.004-3.772-2.023 0-3.588.92-1.472.92-1.472 2.76 0 1.472 1.656 2.484 1.749.92 4.324 1.38 2.669.368 5.612 1.288 3.036.828 5.612 2.116 2.668 1.196 4.324 4.048 1.748 2.76 1.748 6.716 0 4.048-1.84 7.084-1.839 3.036-4.968 4.6a25.8 25.8 0 0 1-6.532 2.3q-3.404.736-7.268.736-11.592 0-17.572-6.072l8.372-9.292q4.049 4.876 9.752 4.876 6.256 0 6.256-3.22 0-1.933-2.392-2.944-2.391-1.012-5.796-1.656a77 77 0 0 1-6.9-1.84q-3.403-1.104-5.796-4.048-2.392-2.944-2.392-7.636 0-7.36 5.52-11.224t13.248-3.864q11.04 0 16.56 5.888M245.917 26.864l-8.464 8.372q-3.036-3.772-8.004-3.772-2.023 0-3.588.92-1.472.92-1.472 2.76 0 1.472 1.656 2.484 1.748.92 4.324 1.38 2.668.368 5.612 1.288 3.036.828 5.612 2.116 2.668 1.196 4.324 4.048 1.748 2.76 1.748 6.716 0 4.048-1.84 7.084t-4.968 4.6a25.8 25.8 0 0 1-6.532 2.3q-3.404.736-7.268.736-11.592 0-17.572-6.072l8.372-9.292q4.048 4.876 9.752 4.876 6.256 0 6.256-3.22 0-1.933-2.392-2.944-2.392-1.012-5.796-1.656a77 77 0 0 1-6.9-1.84q-3.404-1.104-5.796-4.048t-2.392-7.636q0-7.36 5.52-11.224t13.248-3.864q11.04 0 16.56 5.888M193.825 51.98l9.66 7.084q-3.312 4.14-8.372 6.532-5.061 2.3-10.488 2.3-10.58 0-17.756-6.44-7.084-6.532-7.084-17.02t7.084-16.928q7.175-6.532 17.756-6.532 9.66 0 15.272 6.348 5.704 6.348 5.704 17.112v4.324h-32.016q.828 3.956 3.588 6.348 2.851 2.3 6.808 2.3 5.887 0 9.844-5.428m-20.24-12.604h18.216q.092-3.495-2.392-5.98-2.392-2.484-6.072-2.484-4.324 0-6.9 2.484t-2.852 5.98M125.54 66.792V22.08h13.8v7.176h.184q4.507-8.28 12.88-8.28 3.036 0 4.6.46V34.04q-3.22-.92-5.888-.92-3.772 0-6.256 1.012-2.392 1.012-3.588 3.22a14.1 14.1 0 0 0-1.564 4.6q-.369 2.393-.368 6.164v18.676zM70.719 87.768V22.08h12.696v5.888h.184q1.748-2.76 5.52-4.876 3.864-2.116 8.188-2.116 9.843 0 15.916 6.44 6.072 6.44 6.072 16.652 0 9.752-5.612 16.836-5.613 6.992-14.812 6.992-9.936 0-14.168-5.888h-.184v25.76zm15.64-51.52q-2.944 3.128-2.944 8.188t2.944 8.188q2.943 3.128 8.096 3.128 5.151 0 8.096-3.128 2.944-3.128 2.944-8.188t-2.944-8.188-8.096-3.128-8.096 3.128M0 66.792l22.816-34.04L1.288 1.656H19.32l13.892 22.816 13.34-22.816H63.94l-21.068 30.82 23.552 34.316H48.392l-15.916-26.22-15.456 26.22z"
                    />
                </svg>
            </a>
        </h1>
        <ul id="__xe_tab">
            {{-- [D] 해당 depth에서 li.on 추가 --}}
            <li
                    class="step1"
                    data-step="1"
            >
                <a href="#">
                    <span class="xe-sr-only">step1</span>
                </a>
            </li>
            <li
                    class="step2"
                    data-step="2"
            >
                <a href="#">
                    <span class="xe-sr-only">step2</span>
                </a>
            </li>
            <li
                    class="step3"
                    data-step="3"
            >
                <a href="#">
                    <span class="xe-sr-only">step3</span>
                </a>
            </li>
        </ul>
    </div>
</header>
<div class="install-container">
    <div
            class="content __xe_step"
            data-step="0"
    >
        <div class="start_content">
            <h2 class="title-installer">
                XE {{ __XE_VERSION__ }} Installer
            </h2>
            <div class="xe-dropdown">
                <button
                        class="xe-btn"
                        type="button"
                        data-toggle="xe-dropdown"
                >
                    {{ trans('xe::install.localeExpression') }}
                </button>
                <ul class="xe-dropdown-menu">
                    <li>
                        <a
                                href="{{ route('install.index', ['_l' => 'en']) }}"
                                class="__xe_locale_item"
                                data-locale="en"
                        >
                            <i class="country-code"></i>{{ trans('xe::install.localeExpression', [], 'en') }}
                        </a>
                    </li>
                    <li>
                        <a
                                href="{{ route('install.index', ['_l' => 'ko']) }}"
                                class="__xe_locale_item"
                                data-locale="ko"
                        >
                            <i class="country-code"></i>{{ trans('xe::install.localeExpression', [], 'ko') }}
                        </a>
                    </li>
                </ul>
            </div>

            <p class="text-version-check">
                {{ trans('xe::install.checkForInstall') }}
            </p>
            <a
                    href="#"
                    class="btn-start __xe_btn_next"
            >
                {{ trans('xe::install.start') }}
                <i class="xi-arrow-right" style="margin-left: 4px; vertical-align: middle;"></i>
            </a>
        </div>
    </div>

    <div
            class="content __xe_step"
            data-step="1"
            style="display: none;"
    >
        <h2>
            {{ trans('xe::install.systemCheck') }}
        </h2>
        <ul class="system-check-list __xe_check_list">
            {{-- 검사 결과에 따라 li.pass, li.false 추가  --}}
        </ul>
        <div class="btn-center">
            {{-- [D] 모든 항목 pass 시 btn-next로 변경, 버튼태그로 교체 가능  --}}
            <a
                    href="#"
                    class="btn-next __xe_btn_next"
                    style="display: none;"
            >
                {{ trans('xe::install.next') }}
                <i class="xi-angle-right" style="margin-left: 4px; vertical-align: middle;"></i>
            </a>

            <a
                    href="#"
                    class="btn-again __xe_btn_check"
            >
                AGAIN
            </a>
        </div>
    </div>

    <div
            class="content __xe_step"
            data-step="2"
            style="display: none;"
    >
        <h2>
            {{ trans('xe::install.terms') }}
        </h2>
        <textarea
                class="xe-form-control"
                rows="12"
                cols="40"
        >{{ trans('xe::install.termsText') }}</textarea>
        <div class="agree-area">
            <label class="xe-label">
                <input
                        type="checkbox"
                        id="__xe_agree"
                >
                <span class="xe-input-helper"></span>
                <span class="xe-label-text">
                    {{ trans('xe::install.termsReadAndAgree') }}
                </span>
            </label>
        </div>

        <div class="btn-center">
            <a
                    href="#"
                    class="btn-next __xe_btn_next disabled"
            >
                {{ trans('xe::install.next') }}
                <i class="xi-angle-right" style="margin-left: 4px; vertical-align: middle;"></i>
            </a>
        </div>
    </div>

    <div
            class="content __xe_step"
            data-step="3"
            style="display: none;"
    >
        <form
                action="{{ route('install.post') }}"
                method="post"
        >
            @csrf
            <input
                    type="hidden"
                    name="locale"
                    value="{{ trans()->getLocale() }}"
            />

            <h2>
                {{ trans('xe::install.database') }}
            </h2>
            <div class="install-form-group">
                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.driver') }}

                            @if (trans('xe::install.driverTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.driverTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>

                    <div class="xe-col-sm-7 form-input-col">
                        <select
                                class="xe-form-control"
                                name="database_driver"
                        >
                            <option value="mysql">
                                MySQL
                            </option>

                            <option value="cubrid">
                                CUBRID
                            </option>
                        </select>
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.host') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.hostTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.hostTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_host"
                                placeholder="{{ trans('xe::install.inputDBHost') }}(default: localhost)"
                                data-valid-name="{{ trans('xe::install.host') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.port') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.portTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.portTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_port"
                                placeholder="{{ trans('xe::install.inputDBPort') }}(default: 3306)"
                                data-valid-name="{{ trans('xe::install.port') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label for="install_token">{{ trans('xe::install.installToken') }}</label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input type="password" class="xe-form-control" id="install_token"
                               name="install_token" autocomplete="off" required />
                        <small>{{ trans('xe::install.installTokenHelp') }}</small>
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.databaseName') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.databaseNameTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.databaseNameTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_name"
                                placeholder="{{ trans('xe::install.inputDBName') }}"
                                data-valid-name="{{ trans('xe::install.databaseName') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.databaseUserName') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.databaseUserNameTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.databaseUserNameTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_user_name"
                                placeholder="{{ trans('xe::install.inputDBUser') }}(default: root)"
                                data-valid-name="{{ trans('xe::install.databaseUserName') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.databasePassword') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.databasePasswordTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.databasePasswordTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="password"
                                class="xe-form-control"
                                name="database_password"
                                placeholder="{{ trans('xe::install.inputDBPassword') }}"
                                data-valid-name="{{ trans('xe::install.databasePassword') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.databaseCharset') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.databaseCharsetTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.databaseCharsetTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <select
                                class="xe-form-control"
                                id="__xe_database_charset_select"
                        >
                            <option
                                    value="utf8mb4"
                                    selected
                            >
                                utf8mb4
                            </option>

                            <option value="utf8">
                                utf8
                            </option>

                            <option value="latin1">
                                latin1
                            </option>

                            <option value="euckr">
                                euckr
                            </option>

                            <option value="direct">
                                {{ trans('xe::install.directInput') }}
                            </option>
                        </select>
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_charset"
                                id="__xe_database_charset_input"
                                value="utf8mb4"
                                style="display: none; margin-top: 8px;"
                                placeholder="{{ trans('xe::install.inputDBCharset') }}(default: utf8mb4)"
                                data-valid-name="{{ trans('xe::install.databaseCharset') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.tablePrefix') }}
                            @if (trans('xe::install.tablePrefixTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.tablePrefixTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="database_prefix"
                                placeholder="{{ trans('xe::install.inputDBPrefix') }}(default: xe)"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.connectionTest') }}
                            @if (trans('xe::install.connectionTestTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.connectionTestTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <button
                                type="button"
                                id="__xe_test_database"
                                class="xe-btn xe-btn-secondary __xe_btn_db_test"
                                style="border-radius: 4px; padding: 6px 12px; background-color: #f1f2f6; border: 1px solid #dcdde1; color: #2f3640; cursor: pointer; font-weight: 600; font-size: 12px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 6px;"
                        >
                            <i
                                    class="xi-shield-checked-o"
                                    style="font-size: 14px;"
                            ></i>
                            <span
                                    class="btn-text"
                            >
                                {{ trans('xe::install.testConnection') }}
                            </span>
                        </button>
                        <span
                                id="__xe_test_database_result"
                                class="db-test-result"
                                style="display: block; margin-top: 8px; font-weight: 500; font-size: 13px; line-height: 1.5; text-align: left;"
                        ></span>
                    </div>
                </div>
            </div>

            <h2>
                {{ trans('xe::install.websiteInfo') }}
            </h2>
            <div class="install-form-group">
                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.siteAddress') }}
                            @if (trans('xe::install.siteAddressTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.siteAddressTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="web_url"
                                placeholder="URL(http://...)"
                                value="{{ url()->to(null) }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.timeZone') }}
                            @if (trans('xe::install.timeZoneTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.timeZoneTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <select
                                class="xe-form-control"
                                name="web_timezone"
                        >
                            <option value="Asia/Seoul">
                                Asia/Seoul
                            </option>

                            <option value="UTC">
                                UTC
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <h2>
                {{ trans('xe::install.administrator') }}
            </h2>
            <div class="install-form-group">
                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.email') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.emailTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.emailTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="admin_email"
                                placeholder="{{ trans('xe::install.inputAdminEmail') }}"
                                data-valid-name="{{ trans('xe::install.email') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.id') }}
                            @if (trans('xe::install.idTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.idTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="admin_login_id"
                                placeholder="{{ trans('xe::install.inputAdminID') }}(default: admin)"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.nickname') }}
                            @if (trans('xe::install.nicknameTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.nicknameTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="text"
                                class="xe-form-control"
                                name="admin_display_name"
                                placeholder="{{ trans('xe::install.inputAdminName') }}(default: admin)"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.adminPassword') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.adminPasswordTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.adminPasswordTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="password"
                                class="xe-form-control"
                                name="admin_password"
                                placeholder="{{ trans('xe::install.inputAdminPassword') }}"
                                data-valid-name="{{ trans('xe::install.adminPassword') }}"
                        />
                    </div>
                </div>

                <div class="xe-row form-row">
                    <div class="xe-col-sm-5 form-label-col">
                        <label>
                            {{ trans('xe::install.passwordCheck') }}<span
                                    style="color: #ef4444; margin-left: 2px;"
                            >*</span>
                            @if (trans('xe::install.passwordCheckTooltip'))
                                <i
                                        class="xi-help-o"
                                        data-toggle="xe-tooltip"
                                        title="{{ trans('xe::install.passwordCheckTooltip') }}"
                                        data-placement="top"
                                ></i>
                            @endif
                        </label>
                    </div>
                    <div class="xe-col-sm-7 form-input-col">
                        <input
                                type="password"
                                class="xe-form-control"
                                name="admin_password_confirmation"
                                placeholder="{{ trans('xe::install.reInputAdminPassword') }}"
                                data-valid-name="{{ trans('xe::install.passwordCheck') }}"
                        />
                    </div>
                </div>
            </div>

            <div class="btn-center">
                <a
                        href="#"
                        class="btn-next __xe_btn_submit"
                >
                    {{ trans('xe::install.next') }}
                    <i class="xi-angle-right" style="margin-left: 4px; vertical-align: middle;"></i>
                </a>
            </div>
        </form>
    </div>

</div>
<div class="footer">
    <p class="text-copy">
        &copy; 2016-2026 엑스이허브(주)
    </p>
</div>

{{-- Floating Support Widget --}}
<div class="support-widget-container">
    {{-- Floating Support Panel --}}
    <div
            class="support-floating-panel"
            id="__xe_support_panel"
    >
        <button
                type="button"
                class="support-close-btn"
                id="__xe_support_close"
                title="닫기"
        >
            &times;
        </button>
        <div class="support-content">
            <div class="support-icon-area">
                <i class="xi-help-o"></i>
            </div>
            <div class="support-text-area">
                <h3 class="support-title">
                    기술지원이 필요하신가요?
                </h3>
                <p class="support-desc">
                    XE3 공식 기술지원 센터에서 전문가의 도움을 받아 설치와 설정을 더 쉽게 해결해 보세요.
                </p>
                <a
                        href="https://www.xpressengine.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="support-link-btn"
                >
                    공식 기술문의 바로가기 <i class="xi-angle-right-min"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Floating Launcher Button (when panel is collapsed) --}}
    <button
            type="button"
            class="support-launcher-btn"
            id="__xe_support_launcher"
            title="기술지원 센터 열기"
    >
        <i class="xi-comment-o"></i>
    </button>
</div>

<script type="text/javascript">
    $(function () {
        var stepper = {
            current: 0,
            checked: false,
            transitionTimeout1: null,
            transitionTimeout2: null,
            next: function () {
                this.goto(this.current + 1);
            },
            tabOn: function (step) {
                $('#__xe_tab').children().removeClass('on');
                $('#__xe_tab').children('[data-step="' + step + '"]').addClass('on');
            },
            check: function () {
                $('.__xe_check_list').empty();
                check({{ Js::from(trans('xe::install.checkPHPVersion')) }}, 'phpVersion');
                check({{ Js::from(trans('xe::install.checkDirPermission')) }}, 'directoryPermission');
                check({{ Js::from(trans('xe::install.checkPHPExtPDO')) }}, 'pdo');
                check({{ Js::from(trans('xe::install.checkPHPExtCURL')) }}, 'curl');
                check({{ Js::from(trans('xe::install.checkPHPExtFILEINFO')) }}, 'fileinfo');
                check({{ Js::from(trans('xe::install.checkPHPExtGD')) }}, 'gd');
                check({{ Js::from(trans('xe::install.checkPHPExtMBSTRING')) }}, 'mbstring');
                check({{ Js::from(trans('xe::install.checkPHPExtOPENSSL')) }}, 'openssl');
                check({{ Js::from(trans('xe::install.checkPHPExtZIP')) }}, 'zip');

                this.checked = true;
            },
            goto: function (step, isPopState) {
                var self = this;
                step = parseInt(step) || 0;

                if (step == 3 && !$('#__xe_agree').is(':checked')) {
                    alert({{ Js::from(trans('xe::install.termsMustAgree')) }});
                    step = 2;
                }

                var $nextStep = null;
                var nextIndex = -1;
                $('.__xe_step').each(function (i) {
                    if (parseInt($(this).data('step')) == step) {
                        $nextStep = $(this);
                        nextIndex = i;
                        return false;
                    }
                });

                if (!$nextStep || $nextStep.length === 0) return;

                // Cancel any pending transitions
                clearTimeout(self.transitionTimeout1);
                clearTimeout(self.transitionTimeout2);
                self.transitionTimeout1 = null;
                self.transitionTimeout2 = null;

                var $currentStep = $('.__xe_step.active');
                if ($currentStep.length === 0) {
                    $currentStep = $('.__xe_step:visible');
                }

                self.current = step;
                self.tabOn(step);

                if (step == 1 && !self.checked) {
                    self.check();
                }

                // Handle URL state
                var queryParts = window.location.search.replace(/^\?/, '').split('&').filter(function (part) {
                    return part !== '' && !/^step=/.test(part);
                });
                queryParts.push('step=' + step);
                var newUrl = window.location.pathname + '?' + queryParts.join('&') + window.location.hash;
                if (!isPopState) {
                    history.pushState({step: step}, '', newUrl);
                }

                // If the same step is requested, just ensure it's active
                if ($currentStep.length > 0 && $currentStep.attr('data-step') == step) {
                    $('.__xe_step').removeClass('active fade-in fade-out').hide();
                    $nextStep.addClass('active').show();
                    return;
                }

                if ($currentStep.length > 0) {
                    // Make sure other steps are clean
                    $('.__xe_step')
                        .not($currentStep)
                        .removeClass('active fade-in fade-out')
                        .hide();

                    // Transition: Fade out current, then fade in next
                    $currentStep.removeClass('active fade-in').addClass('fade-out');

                    self.transitionTimeout1 = setTimeout(function () {
                        $currentStep.removeClass('fade-out').hide();

                        $nextStep.show().addClass('fade-in');

                        self.transitionTimeout2 = setTimeout(function () {
                            $nextStep.removeClass('fade-in').addClass('active');
                            self.transitionTimeout2 = null;
                        }, 300); // match animation duration (0.3s)

                        self.transitionTimeout1 = null;
                    }, 300); // match animation duration (0.3s)
                } else {
                    // Initial load: show instantly
                    $('.__xe_step').removeClass('active fade-in fade-out').hide();
                    $nextStep.addClass('active').show();
                }
            }
        };

        var checkSystems = [];

        function check(msg, checkKey) {
            checkSystems[checkKey] = false;

            var $statusLabel = $('<strong>').addClass('xe-sr-only').text('ready');
            var $statusIcon = $('<span>').addClass('install-check').append($statusLabel);
            var $message = $('<p>').text(msg);
            var $content = $('<div>').append($statusIcon, $message);
            var $item = $('<li>').addClass('__xe_check ' + checkKey).append($content);

            $('.__xe_check_list').append($item);

            XE.ajax({
                url: {{ Js::from(route('install.check')) }},
                type: 'get',
                dataType: 'json',
                data: {'key': checkKey},
                success: function (checkResponse) {
                    if (checkResponse.result == false) {
                        $('.__xe_check.' + checkKey)
                            .addClass('false')
                            .find('> div')
                            .append($('<strong>').text(checkResponse.message));
                    } else {
                        $('.__xe_check.' + checkKey).addClass('pass')
                    }

                    checkSystems[checkKey] = checkResponse.result;

                    var allSystemChecksPassed = true;
                    for (var key in checkSystems) {
                        if (checkSystems[key] === false) {
                            allSystemChecksPassed = false;
                            break;
                        }
                    }

                    if (allSystemChecksPassed == true) {
                        $('.__xe_btn_check')
                            .hide()
                            .siblings('.__xe_btn_next')
                            .show();
                    }
                }
            });
        }

        function validation(f) {
            if (!$('#__xe_agree').is(':checked')) {
                alert({{ Js::from(trans('xe::install.termsMustAgree')) }});
                stepper.goto(2);
                return false;
            }

            var fields = ['install_token', 'database_name', 'admin_email', 'admin_password', 'admin_password_confirmation'];
            for (var i in fields) {
                var field = fields[i];
                if ($.trim($(f[field]).val()) == '') {
                    $(f[field]).focus();
                    $(f[field]).css('backgroundColor', '#F49EA0');
                    return false;
                }
            }

            var msgPasswordChar = {{ Js::from(trans()->getLocale()) }} === 'ko'
                ? '비밀번호로 사용가능한 문자는 영문과 특수문자만 가능합니다.'
                : 'Password can only contain English letters and special characters.';
            var msgPasswordMatch = {{ Js::from(trans()->getLocale()) }} === 'ko'
                ? '비밀번호가 일치하지 않습니다.'
                : 'Passwords do not match.';

            var password_check = /[^!-\/:-@[-`{-~a-zA-Z0-9]/.test($(f['admin_password']).val())
            if (password_check) {
                $(f['admin_password']).css('backgroundColor', '#F49EA0');
                alert(msgPasswordChar);
                $(f['admin_password']).focus();
                return false;
            }

            if ($(f['admin_password']).val() !== $(f['admin_password_confirmation']).val()) {
                alert(msgPasswordMatch);
                $(f['admin_password_confirmation']).focus();
                return false;
            }

            return true;
        }

        $('.__xe_btn_next').click(function (e) {
            e.preventDefault();
            stepper.next();
        });
        $('.__xe_btn_check').click(function (e) {
            e.preventDefault();
            stepper.check();
        });
        $('.__xe_btn_submit').click(function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $form = $btn.closest('form');
            $btn.hide();
            if (validation($form[0])) {
                $form.submit();
            } else {
                $btn.show();
            }
        });

        $('.__xe_btn_db_test').click(function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $result = $('.db-test-result');
            var $form = $btn.closest('form');

            function runDbTest() {
                var fields = $form.serializeArray().filter(function (field) {
                    return field.name.indexOf('database_') === 0 || field.name === '_token' || field.name === 'install_token';
                });
                $btn.prop('disabled', true).find('.btn-text').text({{ Js::from(trans('xe::install.testingConnection')) }});
                $result.css('color', '#3b82f6').text('Connecting...');
                $.ajax({
                    url: {{ Js::from(route('install.testDb')) }},
                    type: 'POST',
                    dataType: 'json',
                    data: fields,
                    timeout: 10000,
                    success: function (data) {
                        var success = data.result === true;
                        $result.css('color', success ? '#10b981' : '#ef4444').text(data.message).prepend(
                            $('<i>').addClass(success ? 'xi-check-min' : 'xi-close-min').css('margin-right', '4px')
                        );
                    },
                    error: function (xhr) {
                        var message = xhr.responseJSON && xhr.responseJSON.message || 'Database connection could not be confirmed.';
                        $result.css('color', '#ef4444').text(message);
                    },
                    complete: function () {
                        $btn.prop('disabled', false).find('.btn-text').text({{ Js::from(trans('xe::install.testConnection')) }});
                    }
                });
            }

            runDbTest();
        });

        $('.header-inner a').click(function (e) {
            e.preventDefault();
            var step = $(this).parent().data('step');
            if (typeof step !== 'undefined') {
                stepper.goto(step);
            } else if ($(this).closest('h1').length > 0) {
                stepper.goto(0);
            }
        });

        $('#__xe_database_charset_select').change(function () {
            var _value = $(this).val();
            if (_value === 'direct') {
                $('#__xe_database_charset_input').show().val('').focus();
            } else {
                $('#__xe_database_charset_input').hide().val(_value);
            }
        });

        // Toggle Step 2 NEXT button disabled state based on terms agreement
        function updateAgreeState() {
            var $agree = $('#__xe_agree');
            var $btn = $agree.closest('.__xe_step').find('.btn-next');
            if ($agree.is(':checked')) {
                $btn.removeClass('disabled');
            } else {
                $btn.addClass('disabled');
            }
        }

        $('#__xe_agree').change(function () {
            updateAgreeState();
        });
        // Initial setup for agree state
        updateAgreeState();

        $(window).on('popstate', function (e) {
            var state = e.originalEvent.state;
            if (state && typeof state.step !== 'undefined') {
                stepper.goto(state.step, true);
            } else {
                var match = window.location.search.match(/[?&]step=(\d+)/);
                var step = match ? match[1] : 0;
                stepper.goto(step, true);
            }
        });

        var initialStep = window.location.search.match(/[?&]step=(\d+)/);
        var step = initialStep ? initialStep[1] : location.hash.replace(/^#step/, '') || 0;
        stepper.goto(step, true);

        // Floating Support Widget Interaction
        setTimeout(function () {
            $('#__xe_support_panel').addClass('show');
        }, 1000); // 1 second delay for a smooth entry

        $('#__xe_support_close').click(function (e) {
            e.preventDefault();
            $('#__xe_support_panel').removeClass('show');
            setTimeout(function () {
                $('#__xe_support_launcher').addClass('show');
            }, 300);
        });

        $('#__xe_support_launcher').click(function (e) {
            e.preventDefault();
            $('#__xe_support_launcher').removeClass('show');
            setTimeout(function () {
                $('#__xe_support_panel').addClass('show');
            }, 300);
        });

        // Initialize tooltips
        if ($.fn.xeTooltip) {
            $('[data-toggle="xe-tooltip"]').xeTooltip();
        }
    });
</script>

</body>

</html>
