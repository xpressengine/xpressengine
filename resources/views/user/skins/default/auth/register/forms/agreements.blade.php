@php
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\Term> $terms
     * @var \Xpressengine\User\Models\Term $term
     */

    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
    XeFrontend::js('assets/core/user/user_register.js')->load();
@endphp

@if ($terms->isNotEmpty())
    @php
        $agreedTerms = old('user_agree_terms', []);
        if (!is_array($agreedTerms)) {
            $agreedTerms = [];
        }

        $viewContents = xe_trans('xe::viewContents');
    @endphp

    <div
            class="terms-box __xe-register-agreements"
            role="group"
            aria-label="{{ xe_trans('xe::acceptTerms') }}"
    >
        <label class="xu-label-checkradio">
            <input
                    type="checkbox"
                    name="agree"
                    class="__xe-register-agreement-all"
            >
            <span class="xu-label-checkradio__helper"></span>
            <span class="xu-label-checkradio__text">
                {{ xe_trans('xe::msgAgreeAllTerms') }}
            </span>
        </label>

        <ul class="terms-list xu-form-group">
            @foreach ($terms as $term)
                @php
                    $required = $term->isRequire();
                    $title = xe_trans($term->title);
                    $agreed = in_array((string) $term->id, $agreedTerms, true);
                @endphp

                <li>
                    <label class="xu-label-checkradio">
                        <input
                                type="checkbox"
                                name="user_agree_terms[]"
                                value="{{ $term->id }}"
                                @class([$required ? '__xe-register-agreement--require' : '__xe-register-agreement--optional'])
                                @checked($agreed)
                                @if ($required)
                                    data-valid="required"
                                @endif
                                @required($required)
                        >

                        <span class="xu-label-checkradio__helper"></span>

                        <span class="xu-label-checkradio__text">
                            {{ $title }}
                            <span class="xu-label-checkradio__empase">
                                ({{ xe_trans($required ? 'xe::require' : 'xe::optional') }})
                            </span>
                        </span>
                    </label>

                    <a
                            href="{{ route('auth.terms', $term->id) }}"
                            class="terms-list__term-button __xe_terms"
                            aria-label="{{ $title }}: {{ $viewContents }}"
                            aria-haspopup="dialog"
                    >
                        {{ $viewContents }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    @php
        XeFrontend::html('auth.register.terms')->content(<<<'HTML'
            <script>
                jQuery(function ($) {
                    $('.__xe_terms').on('click', function (event) {
                        event.preventDefault();
                        XE.pageModal($(this).attr('href'));
                    });
                });
            </script>
            HTML
        )->load();
    @endphp

    <style>
        .terms-box.__xe-register-agreements .xu-label-checkradio input[type="checkbox"] {
            opacity: 0;
            width: 16px;
            height: 16px;
            top: 3px;
            left: 0;
        }

        .terms-box.__xe-register-agreements input:focus-visible + .xu-label-checkradio__helper,
        .terms-box.__xe-register-agreements .terms-list__term-button:focus-visible {
            outline: 2px solid #345bd9;
            outline-offset: 2px;
        }
    </style>
@endif
