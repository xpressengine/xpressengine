@php
    /**
     * @var string $img
     */
    /**
     * @var string $name
     */
    /**
     * @var string $key
     */

    use Illuminate\Support\Js;
@endphp


<div class="naver-captcha">
    <p>
        {{ xe_trans('xe::enterAsShownInTheImage') }}
    </p>

    <img src="{{ $img }}" alt="{{ xe_trans('xe::automaticInputTextPrevention') }}">

    <button
            type="button"
            class="btn-refresh"
            data-url="{{ route('captcha.naver.reissue') }}"
    >
        {{ xe_trans('xe::refresh') }}
    </button>

    <input
            type="text"
            name="{{ $name }}"
            class="xe-form-control"
            placeholder="{{ xe_trans('xe::automaticInputTextPrevention') }}"
    />
    <input
            type="hidden"
            name="key"
            value="{{ $key }}"
    />
</div>

{{-- blade-formatter-disable --}}
<script>
    window.naverCaptchaReissue = function (elImage, elKey) {
        return window.XE.get({{ Js::from(route('captcha.naver.reissue')) }}).then(function (response) {
            window.jQuery(elKey).val(response.data.key);
            window.jQuery(elImage).attr('src', response.data.img);
        });
    };

    document.querySelectorAll('.naver-captcha .btn-refresh').forEach(function (button) {
        button.onclick = function () {
            const captcha = button.closest('.naver-captcha')
            button.disabled = true

            window.naverCaptchaReissue(captcha.querySelector('img'), captcha.querySelector('input[name="key"]')).then(function () {
                captcha.querySelector('input[type="text"]').value = ''
            }).finally(function () {
                button.disabled = false
            })
        }
    })
</script>{{-- blade-formatter-enable --}}
