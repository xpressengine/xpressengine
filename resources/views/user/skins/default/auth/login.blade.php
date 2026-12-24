@php
    use Xpressengine\User\UserHandler;
    use App\Facades\XeFrontend;

    /**
     * @var array<string, mixed> $config
     */
    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();

    $loginLabel =
        app(UserHandler::class)->isUseLoginId() === true
            ? xe_trans('xe::id') . ' ' . xe_trans('xe::or') . ' ' . xe_trans('xe::email')
            : xe_trans('xe::email');
@endphp

{{-- 로그인 폼  --}}
<div class="user">
    <h2 class="user__title">
        {{ xe_trans('xe::doLogin') }}
    </h2>

    <form
            action="{{ route('login') }}"
            method="post"
    >
        @csrf
        <fieldset>
            <legend>
                {{ xe_trans('xe::doLogin') }}
            </legend>
            <div class="user-login">
                <div class="xu-form-group xu-form-group--large">
                    <input
                            type="text"
                            name="email"
                            aria-label="{{ $loginLabel }}"
                            autocomplete="username"
                            class="xu-form-group__control"
                            placeholder="{{ $loginLabel }}"
                    />
                </div>
                <div class="xu-form-group xu-form-group--large">
                    <input
                            type="password"
                            name="password"
                            aria-label="{{ xe_trans('xe::password') }}"
                            autocomplete="current-password"
                            class="xu-form-group__control"
                            id="password"
                            placeholder="{{ xe_trans('xe::password') }}"
                    />
                </div>
                <div class="float-clear">
                    <label class="xu-label-checkradio xu-label-checkradio--small">
                        <input
                                type="checkbox"
                                class="__xe_keep_login"
                                name="remember"
                        />
                        <span class="xu-label-checkradio__helper"></span>

                        <span class="xu-label-checkradio__text">
                            {{ xe_trans('xe::keepLogin') }}
                        </span>
                    </label>
                    <a
                            href="{{ route('auth.reset') }}"
                            class="user-login-link user-login-link--right"
                    >
                        {{ xe_trans('xe::forgotPassword') }}
                    </a>
                </div>

                {{-- [D] 체크 시 하단메시지 노출 --}}
                <p
                        class="auth-noti"
                        id="__xe_infoRemember"
                        style="display: none;"
                >
                    {{ xe_trans('xe::keepLoginDescription') }}
                </p>

                {{-- recaptcha --}}
                @if ($config['useCaptcha'] === true)
                    {!! uio('captcha') !!}
                @endif

                <button
                        type="submit"
                        class="xu-button xu-button--primary xu-button--block xu-button--large user-login__button"
                >
                    <span class="xu-button__text">
                        {{ xe_trans('xe::login') }}
                    </span>
                </button>
            </div>
        </fieldset>
    </form>

    <p class="auth-user__text">{{ xe_trans('xe::signUpSite') }} <a
                href="{{ route('auth.register') }}"
        >{{ xe_trans('xe::signUp') }}</a></p>
</div>
{{-- //로그인 폼  --}}

@php
    XeFrontend::html('user.keep_login')->content(
        "<script>
            $(function ($) {
              $('.__xe_keep_login').on('change', function () {
                if (this.checked) {
                  $('#__xe_infoRemember').slideDown('fast');
                } else {
                  $('#__xe_infoRemember').slideUp('fast');
                }
              });
            });
        </script>",
    )->load();
@endphp
