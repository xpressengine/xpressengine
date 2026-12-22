@php
    /**
     * @var string $path
     */
    /**
     * @var \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception
     */
    /**
     * @var string $errorBackUrl
     */
    /**
     * @var string $errorBackLabelKey
     */
@endphp

@extends("{$path}._frame")

@section('content')
    <div class="login-header error-{{ $exception->getStatusCode() }}">
        <i class="xi-error-o xi-5x"></i>
        <h1>
            {{ xe_trans('xe::msgMaintenanceMode') }}
        </h1>
    </div>

    <div class="login-body">
        <p><a href="{{ $errorBackUrl }}">{{ xe_trans($errorBackLabelKey) }}</a>
        </p>
    </div>
@endsection
