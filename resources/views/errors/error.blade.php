@php
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Contracts\Support\Renderable|string $errorContents
     */

    XeFrontend::bodyClass('error-page')->load();

    XeFrontend::css('assets/core/error/style.css')->load();
@endphp

{{-- deprecated --}}

<div class="error-page-contents">
    {!! $errorContents !!}
</div>
