@php
    use Illuminate\Support\Str;
    $selectedDriver = old('driver', $config['driver']) ?? '';
@endphp

@section('page_title')
    <h2>{{ xe_trans('xe::captchaSettings') }}</h2>
@endsection
@section('page_description')
    <small>{{ xe_trans('xe::captchaSettingsDescription') }}</small>
@endsection

<form id="__xe_captchaSettingForm" class="panel" style="max-width: 880px"
      action="{{ route('settings.captcha.update') }}" method="post">
    @csrf
    <div class="panel-body">
        <label for="captcha-default">{{ xe_trans('xe::captchaDefaultDriver') }}</label>
        <select id="captcha-default" name="driver" class="form-control" style="max-width: 360px" aria-controls="captcha-options">
            <option value="" @selected($selectedDriver === '')>{{ xe_trans('xe::disuse') }}</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver }}" @selected($driver === $selectedDriver)>
                    {{ $driver === 'google' ? 'Google reCAPTCHA' : ucfirst($driver) }}
                </option>
            @endforeach
        </select>
        <div id="captcha-options" aria-live="polite">
            <p class="help-block" style="margin: 10px 0 0" @if ($selectedDriver !== '') hidden @endif>
                {{ xe_trans('xe::captchaDisabledHint') }}
            </p>
            @foreach ($config['apis'] as $driver => $driverConfig)
                <fieldset data-driver="{{ $driver }}" style="min-width: 0; margin-top: 20px; padding-top: 16px; border-top: 1px solid #ebecf0"
                          @if ($driver !== $selectedDriver) hidden disabled @endif>
                    <legend class="sr-only">{{ ucfirst($driver) }} CAPTCHA</legend>
                    <div class="row">
                        @foreach ($driverConfig as $fieldName => $value)
                            @php
                                $inputId = 'captcha-' . $driver . '-' . $fieldName;
                                $label = Str::headline($fieldName);
                                $secret = str_contains(strtolower($fieldName), 'secret');
                                $configured = $secretConfigured[$driver][$fieldName] ?? false;
                                $placeholder = $driver === 'google' && in_array($fieldName, ['siteKey', 'secretKey'], true)
                                    ? xe_trans('xe::captchaGoogle'.ucfirst($fieldName).'Placeholder')
                                    : $label;
                            @endphp
                            <div class="col-sm-6 form-group">
                                <label for="{{ $inputId }}">{{ $label }}</label>
                                <input id="{{ $inputId }}" class="form-control" type="{{ $secret ? 'password' : 'text' }}"
                                       name="apis[{{ $driver }}][{{ $fieldName }}]"
                                       value="{{ $secret ? '' : $value }}"
                                       placeholder="{{ $configured ? xe_trans('xe::configured') : $placeholder }}"
                                       @if ($secret) autocomplete="new-password" @endif>
                                @if ($secret)
                                    <p class="help-block">{{ xe_trans('xe::captchaSecretDescription') }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </div>
    <div class="panel-footer text-right">
        <button type="submit" class="btn btn-primary">{{ xe_trans('xe::save') }}</button>
    </div>
</form>

<script>
    (() => {
        const select = document.getElementById('captcha-default');
        const options = document.getElementById('captcha-options');
        function showDriver() {
            options.querySelector('p').hidden = select.value !== '';
            for (const fields of options.querySelectorAll('fieldset')) {
                fields.hidden = fields.disabled = fields.dataset.driver !== select.value;
            }
        }
        select.addEventListener('change', showDriver);
        showDriver();
    })();
</script>
