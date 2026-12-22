@php
    /**
     * @var \Illuminate\Contracts\Support\Renderable|string $errorContents
     */

    use App\Facades\XeFrontend;
@endphp


{{-- deprecated --}}


@php
    XeFrontend::bodyClass('error-page')->load();

    XeFrontend::css('assets/core/error/style.css')->load();
@endphp

<div class="error-page-contents">

    {!! $errorContents !!}

</div>
