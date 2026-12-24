@php
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\Term> $terms
     * @var \Xpressengine\User\Models\Term $term
     */

    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
    XeFrontend::js('assets/core/user/user_register.js')->load();
@endphp

@if ($terms->count() > 0)
    @php
        /**
         * @var mixed $agreedTerms
         */
        $agreedTerms = old('user_agree_terms', []);
        $agreedTerms = is_array($agreedTerms) ? $agreedTerms : [];
        /**
         * @var array<array-key, mixed> $agreedTerms
         */
    @endphp

    <div
            class="terms-box __xe-register-aggrements"
            role="group"
            aria-label="{{ xe_trans('xe::acceptTerms') }}"
    >
        <label class="xu-label-checkradio">
            <input
                type="checkbox"
                name="agree"
                    class="__xe-register-aggrement-all"
            />
            <span class="xu-label-checkradio__helper"></span>
            <span class="xu-label-checkradio__text">
                {{ xe_trans('xe::msgAgreeAllTerms') }}
            </span>
        </label>

        <ul class="terms-list xu-form-group">
            @foreach ($terms as $term)
                @php
                    /**
                     * @var bool $required
                     */
                    $required = $term->isRequire();
                    /**
                     * @var string $title
                     */
                    $title = xe_trans($term->title);
                @endphp

                <li>
                    <label class="xu-label-checkradio">
                        <input
                                type="checkbox"
                                name="user_agree_terms[]"
                                value="{{ $term->id }}"
                            @class([$required ? '__xe-register-aggrement--require' : '__xe-register-aggrement--optional'])
                                @checked(in_array((string) $term->id, $agreedTerms, true))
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
                            aria-label="{{ $title }}: {{ xe_trans('xe::viewContents') }}"
                            aria-haspopup="dialog"
                    >
                        {{ xe_trans('xe::viewContents') }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    {{-- blade-formatter-disable --}}
    @php
        XeFrontend::html('auth.register.terms')->content("
<script>
$(function ($) {
  $('.__xe_terms').on('click', function (e) {
    e.preventDefault();

    XE.pageModal($(this).attr('href'));
  });
});
</script>
")->load();
    @endphp
    {{-- blade-formatter-enable --}}

    {{-- blade-formatter-disable --}}
    <style>
        .terms-box.__xe-register-aggrements .xu-label-checkradio input[type="checkbox"] {
            opacity: 0;
            width: 16px;
            height: 16px;
            top: 3px;
            left: 0;
        }

        .terms-box.__xe-register-aggrements input:focus-visible + .xu-label-checkradio__helper,
        .terms-box.__xe-register-aggrements .terms-list__term-button:focus-visible {
            outline: 2px solid #345bd9;
            outline-offset: 2px;
        }
    </style>
    {{-- blade-formatter-enable --}}
@endif
