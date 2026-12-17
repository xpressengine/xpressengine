<div class="naver-captcha">
    <p>
        {{ xe_trans('xe::enterAsShownInTheImage') }}
    </p>

    <img
        src="{{ $img }}"
        alt="{{ xe_trans('xe::automaticInputTextPrevention') }}"
    >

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
    >
    <input
        type="hidden"
        name="key"
        value="{{ $key }}"
    >
</div>

<script>
  document.querySelectorAll('.naver-captcha .btn-refresh').forEach(function (button) {
    button.onclick = function () {
      const captcha = button.closest('.naver-captcha')
      button.disabled = true
      window.XE.get(button.dataset.url).then(function (response) {
        captcha.querySelector('input[name="key"]').value = response.data.key
        captcha.querySelector('img').src = response.data.img
        captcha.querySelector('input[type="text"]').value = ''
      }).finally(function () {
        button.disabled = false
      })
    }
  })
</script>
