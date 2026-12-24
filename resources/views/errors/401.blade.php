@php
    use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
    use Illuminate\Support\Facades\Auth;

    /**
     * @var string $path
     * @var \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception
     * @var string $errorBackUrl
     * @var string $errorBackLabelKey
     */

@endphp

@extends("{$path}._frame")

@section('content')
    <div @class(['login-header error-'.e($exception->getStatusCode())])>
        <i class="xi-error-o xi-5x"></i>
        @if (!Auth::check() && $exception instanceof AccessDeniedHttpException)
            <h1>
                {{ xe_trans('xe::tryAfterLogin') }}
            </h1>
        @else
            <h1>
                {!! $exception->getMessage() !!}
            </h1>
        @endif
    </div>
    <div class="login-body">
        <p>
            @guest
                <a href="{{ route('login') }}">
                    {{ xe_trans('xe::login') }}
                </a>
            @else
                <a href="{{ $errorBackUrl }}">
                    {{ xe_trans($errorBackLabelKey) }}
                </a>
            @endguest
        </p>
    </div>
    <div class="login-footer">
        @auth
            <a href="{{ route('logout') }}">
                {{ xe_trans('xe::logout') }}
            </a>
        @else
            <a href="{{ route('auth.reset') }}">
                {{ xe_trans('xe::findPassword') }}
            </a>
            <span class="bar">
                |
            </span>
            <a href="{{ route('auth.register') }}">
                <span>{{ xe_trans('xe::signUp') }}</span>
            </a>
        @endauth
    </div>
@endsection
