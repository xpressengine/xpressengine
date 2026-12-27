@php
    use Xpressengine\Config\ConfigManager;
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\Term> $terms
     * @var \Xpressengine\User\Models\Term $term
     * @var bool $required
     */

    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
    XeFrontend::js('assets/core/user/user_register.js')->load();
@endphp

<div class="user user--signup user--terms">
    <h2 class="user__title">
        {{ xe_trans('xe::signUp') }}
    </h2>

    <p class="user__text">
        {!! nl2br(e(app(ConfigManager::class)->getVal('user.register.register_guide'))) !!}
    </p>

    <form method="post" action="{{ route('auth.register.term_agree') }}">
        @csrf

        <fieldset class="__xe-register-agreements">
            <legend>
                {{ xe_trans('xe::acceptTerms') }}
            </legend>
            <div class="user-terms">
                <label class="xu-label-checkradio">
                    <input
                            type="checkbox"
                            name="agree"
                            class="__xe-register-agreement-all"
                    />
                    <span class="xu-label-checkradio__helper"></span>

                    <span class="xu-label-checkradio__text">
                        {{ xe_trans('xe::msgAgreeAllTerms') }}
                    </span>
                </label>

                @foreach ($terms as $term)
                    @php($required = $term->isRequire())

                    <div class="terms-box xu-form-group">
                        <label class="xu-label-checkradio">
                            <input
                                    type="checkbox"
                                    name="{{ $term->id }}"
                                    value="on"
                                    @class([$required ? '__xe-register-agreement--require' : '__xe-register-agreement--optional'])
                                    @checked(old($term->id) === 'on')
                                    @if ($required)
                                        data-valid="required"
                                    @endif
                                    @required($required)
                            >

                            <span class="xu-label-checkradio__helper"></span>

                            <span
                                    class="xu-label-checkradio__text"
                                    id="term-title-{{ $term->id }}"
                            >
                                {{ xe_trans($term->title) }}

                                <span class="xu-label-checkradio__empase">
                                    ({{ xe_trans($required ? 'xe::require' : 'xe::optional') }})
                                </span>
                            </span>
                        </label>
                        <div
                                class="terms-content"
                                role="region"
                                aria-labelledby="term-title-{{ $term->id }}"
                                tabindex="0"
                        >
                            {!! xe_trans($term->content) !!}
                        </div>
                    </div>
                @endforeach

                <div class="button-box button-box--type2">
                    <a
                            href="{{ url('/') }}"
                            class="xu-button xu-button--default xu-button--large user__button-default"
                    >
                        <span class="xu-button__text">
                            {{ xe_trans('xe::cancel') }}
                        </span>
                    </a>

                    <button
                            type="submit"
                            class="xu-button xu-button--primary xu-button--block xu-button--large"
                    >
                        <span class="xu-button__text">
                            {{ xe_trans('xe::confirm') }}
                        </span>
                    </button>
                </div>
            </div>
        </fieldset>
    </form>
</div>

<style>
    .user--terms .xu-label-checkradio input[type="checkbox"] {
        opacity: 0;
        width: 16px;
        height: 16px;
        top: 3px;
        left: 0;
    }

    .user--terms input:focus-visible + .xu-label-checkradio__helper,
    .user--terms .terms-content:focus-visible {
        outline: 2px solid #345bd9;
        outline-offset: 2px;
    }

    .user--terms .terms-box .terms-content {
        color: #505f79;
        overflow-wrap: anywhere;
    }
</style>
