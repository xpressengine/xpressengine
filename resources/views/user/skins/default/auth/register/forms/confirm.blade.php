@php
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Support\Fluent $token
     */
    /**
     * @var mixed $code
     */
@endphp


<input
        type="hidden"
        name="register_token"
        data-register-email="{{ $token->email }}"
        value="{{ $token->id }}"
/>
<h4>
    {{ xe_trans('xe::inputEmailConfirmCode') }}
</h4>
<div>
    <div class="auth-group">
        <p>
            {{ xe_trans('xe::inputEmailConfirmCodeDescription', ['email' => $token->email]) }}
        </p>
        <label for="code" class="xe-sr-only">
            {{ xe_trans('xe::confirmCode') }}
        </label>
        <input
                type="text"
                id="code"
                class="xe-form-control"
                placeholder="{{ xe_trans('xe::confirmCode') }}"
                name="code"
                autocomplete="one-time-code"
                value="{{ $code ?? '' }}"
        />
    </div>
</div>
<hr>

{{-- blade-formatter-disable --}}@php
    XeFrontend::html('email.setter')->content(<<<'HTML'
<script>
    jQuery(function () {
        for (const token of document.querySelectorAll('input[name="register_token"][data-register-email]')) {
            const email = token.form?.querySelector('input[name="email"]');
            if (email) {
                email.readOnly = true;
                email.value = token.dataset.registerEmail;
            }
        }
    });
</script>
HTML
    )->load();
@endphp{{-- blade-formatter-enable --}}
