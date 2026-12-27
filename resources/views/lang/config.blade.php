@php
    $enabled = (array) old('locales', $settings['locales']);
    $mode = old('mode', $settings['locale_type'] ?? 'input');
    $formats = ['input' => ['localeInput', 'example.com/board?_l=en'], 'route' => ['localePath', 'example.com/en/board'], 'domain' => ['localeDomain', 'en.example.com/board']];
@endphp

@section('page_title')
    <h2>{{ xe_trans('xe::localeSettings') }}</h2>
@endsection

<div class="container-fluid container-fluid--part" id="language-settings">
    <div class="panel">
        <div class="panel-heading">
            <a class="pull-right" href="{{ route('settings.lang.index') }}">{{ xe_trans('xe::multilingualInput') }}</a>
            <h3 class="panel-title">{{ xe_trans('xe::localeFormat') }}</h3>
        </div>
        <div class="panel-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first('pack') ?: xe_trans('xe::localeInvalid') }}</div>
            @endif
            <form action="{{ route('settings.lang.update') }}" method="post" id="locale-form">
                @csrf
                @method('PUT')
                <fieldset class="form-group">
                    <legend>{{ xe_trans('xe::localeFormat') }}</legend>
                    @foreach ($formats as $key => [$label, $example])
                        <div class="radio">
                            <label><input type="radio" name="mode" value="{{ $key }}" @checked($mode === $key)> {{ xe_trans('xe::'.$label) }}</label>
                            <code>{{ $example }}</code>
                        </div>
                    @endforeach
                    <input type="hidden" name="auto_detect" value="0">
                    <label><input type="checkbox" name="auto_detect" value="1" @checked(old('auto_detect', $settings['auto_detect'] ?? false))> {{ xe_trans('xe::localeDetect') }}</label>
                </fieldset>
                <fieldset class="form-group">
                    <legend>{{ xe_trans('xe::localeLanguages') }}</legend>
                    <h4 aria-hidden="true">{{ xe_trans('xe::localeLanguages') }}</h4>
                    <div class="form-group">
                        <label for="locale-search">{{ xe_trans('xe::localeSearch') }}</label>
                        <input type="search" class="form-control" id="locale-search">
                    </div>
                    <p data-domain>{{ xe_trans('xe::localeDomainHelp') }}</p>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead><tr>
                                <th>{{ xe_trans('xe::localeEnabled') }}</th>
                                <th>{{ xe_trans('xe::localeLanguage') }}</th>
                                <th>{{ xe_trans('xe::localeDefault') }}</th>
                                <th>{{ xe_trans('xe::localeFallback') }}</th>
                                <th data-domain>{{ xe_trans('xe::localeDomain') }}</th>
                            </tr></thead>
                            <tbody>
                            @foreach ($settings['localeTexts'] as $code => $name)
                                <tr data-language="{{ $code }} {{ $name }}">
                                    <td><input id="enable-{{ $code }}" type="checkbox" name="locales[]" value="{{ $code }}" @checked(in_array($code, $enabled, true))></td>
                                    <th scope="row"><label for="enable-{{ $code }}">{{ $name }} <small>{{ $code }}</small></label></th>
                                    @foreach (['default' => 'localeDefault', 'fallback' => 'localeFallback'] as $field => $title)
                                        <td><input type="radio" aria-label="{{ xe_trans('xe::'.$title) }}: {{ $name }}" name="{{ $field }}" value="{{ $code }}" @checked(old($field, $field === 'default' ? $settings['locales'][0] : $settings['fallback']) === $code)></td>
                                    @endforeach
                                    <td data-domain>
                                        <input class="form-control" type="text" name="domains[{{ $code }}]" aria-label="{{ xe_trans('xe::localeDomain') }}: {{ $name }}" value="{{ old('domains.'.$code, $settings['locale_type'] === 'domain' ? ($settings['locale_domains'][$code] ?? '') : '') }}" placeholder="{{ strtolower($code) }}.example.com" maxlength="253">
                                        @error('domains.'.$code)<span class="text-danger">{{ $message }}</span>@enderror
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </fieldset>
                <button class="btn btn-primary" type="submit">{{ xe_trans('xe::save') }}</button>
                <button class="btn btn-default" type="submit" form="locale-reset">{{ xe_trans('xe::localeReset') }}</button>
            </form>
            <form id="locale-reset" action="{{ route('settings.lang.reset') }}" method="post" data-confirm="{{ xe_trans('xe::localeResetHelp') }}">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
    <div class="panel">
        <div class="panel-heading"><h3 class="panel-title">{{ xe_trans('xe::localePacks') }}</h3></div>
        <div class="panel-body">
            <form action="{{ route('settings.lang.packs.store') }}" method="post" enctype="multipart/form-data">
                @csrf
                <label for="language-pack">{{ xe_trans('xe::localePackHelp') }}</label>
                <input type="file" class="form-group" name="pack" id="language-pack" accept=".json" required>
                <button type="submit" class="btn btn-default">{{ xe_trans('xe::localeInstall') }}</button>
            </form>
            @foreach ($packs as $code => $name)
                <form class="well well-sm" method="post" action="{{ route('settings.lang.packs.destroy', ['locale' => $code]) }}" data-confirm="{{ xe_trans('xe::localePackDelete') }}">
                    @csrf
                    @method('DELETE')
                    {{ $name }} ({{ $code }})
                    <button type="submit" class="btn btn-danger btn-sm" @disabled(in_array($code, $settings['locales'], true))>{{ xe_trans('xe::localeRemove') }}</button>
                </form>
            @endforeach
        </div>
    </div>
</div>
<script>
    (() => {
        const form = document.getElementById('locale-form')
        const rows = form.querySelectorAll('[data-language]')
        const search = document.getElementById('locale-search')
        function refresh () {
            const domain = form.elements.mode.value === 'domain'
            form.querySelectorAll('[data-domain]').forEach(el => { el.hidden = !domain })
            rows.forEach(row => {
                const enabled = row.querySelector('[type=checkbox]').checked
                row.querySelectorAll('[type=radio]').forEach(input => {
                    if (!enabled) input.checked = false
                    input.disabled = !enabled
                    input.required = enabled
                })
                const host = row.querySelector('[type=text]')
                host.disabled = !domain || !enabled
                host.required = !host.disabled
            })
        }
        form.addEventListener('change', refresh)
        search.addEventListener('input', () => {
            const query = search.value.trim().toLowerCase()
            rows.forEach(row => { row.hidden = !row.dataset.language.toLowerCase().includes(query) })
        })
        form.addEventListener('invalid', () => { rows.forEach(row => { row.hidden = false }); search.value = '' }, true)
        document.querySelectorAll('#language-settings [data-confirm]').forEach(el => {
            el.addEventListener('submit', event => { if (!window.confirm(el.dataset.confirm)) event.preventDefault() })
        })
        refresh()
    })()
</script>
