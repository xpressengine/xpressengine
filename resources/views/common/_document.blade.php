@php
    use Xpressengine\Translation\Translator;
    use App\Facades\XeLang;
    use App\Facades\XeFrontend;
    use Xpressengine\Presenter\Html\Constants\OutputLocation as Location;
    use Xpressengine\User\Rating;

    /**
     * @var \Illuminate\Contracts\Support\Renderable|string $content
     * @var string $baseUrl
     * @var string $assetsUrl
     * @var \Xpressengine\User\UserInterface|null $currentUser
     * @var string $currentUserId
     * @var string $userRating
     * @var bool $isSettingsUser
     * @var array<string, mixed> $xeConfig
     * @var mixed $locale
     * @var bool $useDefaultViewport
     */

    $baseUrl = url('/');
    $assetsUrl = request()->root();
    $currentUser = auth()->user();
    $currentUserId = (string) ($currentUser?->getId() ?? '');
    $userRating = $currentUser?->getRating() ?? 'guest';

    $isSettingsUser = in_array($userRating, [Rating::SUPER, Rating::MANAGER], strict: true);

    $xeConfig = config('xe');
    $locale = request()->cookie('locale') ?: app(Translator::class)->getLocale();

    // 테마가 meta 또는 사용자 정의 head 슬롯에 지정한 viewport를 우선한다.
    $__viewport = '~<meta\b[^>]*?\sname\s*=\s*(?:"viewport"|\'viewport\'|viewport(?=[\s/>]))~i';
@endphp

<!DOCTYPE html>
<html lang="{{ XeLang::getLocale() }}">

<head>
    {{-- HEAD: custom tags (prepend) --}}
    @php($__headPrepend = XeFrontend::output('html', Location::HEAD_PREPEND))
    {!! $__headPrepend !!}
    {!! XeFrontend::output('jsVariable', Location::HEAD_PREPEND) !!}

    {{-- META --}}
    <meta charset="utf-8">
    <meta name="Generator" content="XpressEngine 3">

    @php($__meta = XeFrontend::output('meta'))
    {!! $__meta !!}
    {!! XeFrontend::output('preload') !!}

    {{-- TITLE --}}
    @include('common._headAssets')

    {{-- HEAD: custom tags (append) --}}
    @php($__headAppend = XeFrontend::output('html', Location::HEAD_APPEND))
    {!! $__headAppend !!}

    @if ($useDefaultViewport
        && !preg_match($__viewport, (string) $__meta)
        && !preg_match($__viewport, (string) $__headPrepend)
        && !preg_match($__viewport, (string) $__headAppend))
        <meta name="viewport" content="width=device-width, initial-scale=1">
    @endif

</head>

<body @class([e(XeFrontend::output('bodyClass'))])>

    {{-- JS: body.prepend --}}
    {!! XeFrontend::output('js', Location::BODY_PREPEND) !!}
    {!! XeFrontend::output('jsVariable', Location::BODY_PREPEND) !!}

    {{-- CSS: body.prepend --}}
    {!! XeFrontend::output('css', Location::BODY_PREPEND) !!}

    {{-- BODY: custom tags (prepend) --}}
    {!! XeFrontend::output('html', Location::BODY_PREPEND) !!}

    {!! $content !!}

    {{-- JS: body.append --}}
    {!! XeFrontend::output('js', Location::BODY_APPEND) !!}
    {!! XeFrontend::output('jsVariable', Location::BODY_APPEND) !!}

    {{-- CSS: body.append --}}
    {!! XeFrontend::output('css', Location::BODY_APPEND) !!}

    {{-- BODY: custom tags (append) --}}
    {!! XeFrontend::output('html', Location::BODY_APPEND) !!}

    @include(data_get($xeConfig, 'HtmlWrapper.alert'))

</body>

</html>
