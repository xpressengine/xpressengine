@php
    use Illuminate\Support\Str;

    /**
     * @var array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * } $config
     *
     * @var array<int, string> $drivers
     * @var array<string, array<string, bool>> $secretConfigured
     * @var string $driver
     * @var array<string, mixed> $driverConfig
     * @var string $fieldName
     * @var mixed $value
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::captchaSettings') }}
    </h2>
@endsection

@section('page_description')
    <small>
        {{ xe_trans('xe::captchaSettingsDescription') }}
    </small>
@endsection

<div class="panel-group">
    <form
            role="form"
            action="{{ route('settings.captcha.update') }}"
            method="post"
            id="__xe_captchaSettingForm"
    >
        @csrf

        <div class="panel" style="margin-bottom: 25px;">
            <div class="panel-heading">
                <div class="pull-left">
                    <h3 class="panel-title">
                        {{ xe_trans('xe::captchaDefaultDriver') }}
                    </h3>
                    <p>
                        {{ xe_trans('xe::captchaDefaultDriverDescription') }}
                    </p>
                </div>
            </div>

            <div class="panel-collapse collapse in">
                <div class="panel-body">
                    <div class="form-group">
                        <label for="captcha-default">
                            {{ xe_trans('xe::captchaDefaultDriver') }}
                        </label>

                        <select
                                id="captcha-default"
                                name="driver"
                                class="form-control"
                        >
                            @foreach ($drivers as $driver)
                                <option value="{{ $driver }}" @selected($config['driver'] === $driver)>
                                    {{ ucfirst($driver) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div
                class="panel-group"
                id="captcha-accordion"
                role="tablist"
                aria-multiselectable="true"
        >
            @foreach ($config['apis'] as $driver => $driverConfig)
                @php
                    $driverCollapseId = 'captcha-' . $driver . '-collapse';
                    $driverHeadingId = 'captcha-' . $driver . '-heading';
                    $isDefaultDriver = $driver === $config['driver'];
                    $driverBodyClass = $isDefaultDriver
                        ? 'panel-collapse collapse in'
                        : 'panel-collapse collapse';
                @endphp

                <div class="panel">
                    <div class="panel-heading" id="{{ $driverHeadingId }}">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ ucfirst($driver) }} CAPTCHA
                                @if ($isDefaultDriver)
                                    <small>
                                        ({{ xe_trans('xe::default') }})
                                    </small>
                                @endif
                            </h3>
                            <p>
                                {{ xe_trans('xe::captchaSecretDescription') }}
                            </p>
                        </div>
                        <div class="pull-right">
                            <a
                                    data-toggle="collapse"
                                    data-parent="#captcha-accordion"
                                    href="#{{ $driverCollapseId }}"
                                    class="btn-link panel-toggle"
                            >
                                <i class="xi-angle-down"></i><i class="xi-angle-up"></i>
                                <span class="sr-only">
                                    {{ xe_trans('xe::fold') }}
                                </span>
                            </a>
                        </div>
                    </div>

                    <div
                            id="{{ $driverCollapseId }}"
                            @class([e($driverBodyClass)])
                            role="tabpanel"
                            aria-labelledby="{{ $driverHeadingId }}"
                    >
                        <div class="panel-body">
                            <div class="row">
                                @foreach ($driverConfig as $fieldName => $value)
                                    @php
                                        $inputId = 'captcha-' . $driver . '-' . $fieldName;

                                        // 입력 필드명을 화면에 표시할 수 있는 라벨 형태로 바꾼다.
                                        $fieldLabel = Str::headline($fieldName);

                                        $isSecretField = str_contains(
                                            strtolower($fieldName),
                                            'secret',
                                        );
                                        $isSecretConfigured =
                                            $secretConfigured[$driver][$fieldName] ?? false;

                                        $inputType = $isSecretField ? 'password' : 'text';
                                        $inputPlaceholder = $isSecretConfigured
                                            ? xe_trans('xe::configured')
                                            : $fieldLabel;
                                        $inputAutocomplete = $isSecretField ? 'new-password' : null;
                                        $inputAutocompleteAttribute =
                                            $inputAutocomplete !== null
                                                ? 'autocomplete="' . $inputAutocomplete . '"'
                                                : '';
                                    @endphp

                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label
                                                    for="{{ $inputId }}"
                                            >
                                                {{ $fieldLabel }}
                                            </label>
                                            <input
                                                    id="{{ $inputId }}"
                                                    type="{{ $inputType }}"
                                                    class="form-control"
                                                    name="apis[{{ $driver }}][{{ $fieldName }}]"
                                                    value="{{ $isSecretField ? '' : $value }}"
                                                    placeholder="{{ $inputPlaceholder }}"
                                                    {!! $inputAutocompleteAttribute !!}
                                            >
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="panel">
            <div class="panel-body">
                <button type="submit" class="btn btn-primary">
                    {{ xe_trans('xe::save') }}
                </button>
            </div>
        </div>
    </form>
</div>
