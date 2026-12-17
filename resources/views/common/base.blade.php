@use('App\Facades\XeFrontend')
@use('App\Facades\XeLang')
@use('Illuminate\Support\Facades\Auth')

<!DOCTYPE html>
<html lang="{{ app('xe.translator')->getLocale() }}">

<head>
    <!-- CUSTOM TAGS -->
    {!! XeFrontend::output('html', 'head.prepend') !!}

    <!-- META -->
    <meta charset="utf-8">
    <meta name="Generator" content="XpressEngine 3">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    {!! XeFrontend::output('meta') !!}
    {!! XeFrontend::output('preload') !!}

    <!-- TITLE -->
    <title>{!! XeLang::trans(XeFrontend::output('title')) !!}</title>

    <!-- ICON -->
    {!! XeFrontend::output('icon') !!}

    <!-- CSS -->
    {!! XeFrontend::output('css') !!}

    <!-- JS at head.prepend -->
    <script>
        window.xeBaseURL = {{ Illuminate\Support\Js::from((string) url('/')) }}; // @DEPRECATED
    </script>
    {!! XeFrontend::output('js', 'head.prepend') !!}

    <script>
        if (window.XE) {
            XE.setup({
                baseURL: {{ Illuminate\Support\Js::from((string) (url('/'))) }},
                assetsURL: {{ Illuminate\Support\Js::from((string) (request()->root())) }},
                userToken: {{ Illuminate\Support\Js::from((string) csrf_token()) }},
                loginUserId: {{ Illuminate\Support\Js::from((string) (Auth::check() ? Auth::user()->getId() : '')) }}, // @DEPRECATED
                user: {
                    id: {{ Illuminate\Support\Js::from((string) (Auth::user()->getId())) }},
                    rating: {{ Illuminate\Support\Js::from((string) (Auth::user()->getRating())) }}
                },
                useXeSpinner: true, // @DEPRECATED
                locale: {{ Illuminate\Support\Js::from((string) (app()->getLocale())) }},
                defaultLocale: {{ Illuminate\Support\Js::from((string) (app('xe.translator')->getLocale())) }},
                fixedPrefix: {{ Illuminate\Support\Js::from((string) (app('config')['xe.routing.fixedPrefix'])) }},
                @if (in_array(Auth::user()->getRating(), [\Xpressengine\User\Rating::SUPER, \Xpressengine\User\Rating::MANAGER]))
                settingsPrefix: {{ Illuminate\Support\Js::from((string) (app('config')['xe.routing.settingsPrefix'])) }},
                @endif
                routes: {!! XeFrontend::output('route') !!},
                ruleSet: {!! XeFrontend::output('rule') !!},
                translation: {!! XeFrontend::output('translation') !!},
                passwordRules: {{ Illuminate\Support\Js::from((string) app('xe.config')->getVal('user.register.password_rules')) }}
            });
        }
        if (jQuery) {
            jQuery.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': {{ Illuminate\Support\Js::from((string) (csrf_token())) }}
                }
            });
        }
    </script>

    <!-- JS at head.append -->
    {!! XeFrontend::output('js', 'head.append') !!}

    <!-- CUSTOM TAGS -->
    {!! XeFrontend::output('html', 'head.append') !!}

</head>

<body class="{!! XeFrontend::output('bodyClass') !!}">

    <!-- JS at body.prepend -->
    {!! XeFrontend::output('js', 'body.prepend') !!}

    <!-- CUSTOM TAGS -->
    {!! XeFrontend::output('html', 'body.prepend') !!}

    {!! $content !!}

    <!-- JS at body.append -->
    {!! XeFrontend::output('js', 'body.append') !!}

    <!-- CUSTOM TAGS -->
    {!! XeFrontend::output('html', 'body.append') !!}

    @include(app('config')['xe.HtmlWrapper.alert'])

</body>

</html>
