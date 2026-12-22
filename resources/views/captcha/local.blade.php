@php
    /**
     * @var string $config
     */
    /**
     * @var string $name
     */
@endphp

<div class="xu-form-group xu-form-group--large" data-captcha-config="{{ $config }}">
    <div class="xu-form-group__box xu-form-group__box--icon-right">
        <input
                class="xe-form-control xu-form-group__control"
                name="{{ $name }}"
                type="text"
                placeholder="{{ xe_trans('xe::captchaPlaceholder') }}"
                autocomplete="off"
                required
        />
        <input
                type="hidden"
                name="key"
                value=""
        />
        <button
                type="button"
                class="xu-form-group__icon __xe-refresh-captcha"
                aria-label="{{ xe_trans('xe::refresh') }}"
        >
            <i class="xi-refresh" aria-hidden="true"></i>
        </button>
    </div>
    <div class="xu-captcha-image text-center">
        <img
                class="captcha_image"
                src="{{ captcha_src($config) }}"
                alt="{{ xe_trans('xe::automaticInputTextPrevention') }}"
        >
        <button type="button" class="btn btn-default btn-sm">
            {{ xe_trans('xe::refresh') }}
        </button>
    </div>
    {{-- blade-formatter-disable --}}<script>
        (() => {
            const group = document.currentScript.parentElement;
            const image = group.querySelector('img');
            const answer = group.querySelector('input[type=text]');
            const source = new URL(image.src);
            const key = group.querySelector('input[name=key]');
            const buttons = group.querySelectorAll('button');
            const refresh = async () => {
                buttons.forEach(button => button.disabled = true);
                answer.value = '';
                try {
                    const response = await fetch(@js(url('captcha/api')) + '/' + encodeURIComponent(group.dataset.captchaConfig), {
                        cache: 'no-store', headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) throw new Error(response.statusText);
                    const captcha = await response.json();
                    image.src = captcha.img;
                    key.value = captcha.key;
                } catch {
                    key.value = '';
                    source.searchParams.set('refresh', Date.now());
                    image.src = source.href;
                } finally {
                    buttons.forEach(button => button.disabled = false);
                }
            };
            buttons.forEach(button => button.addEventListener('click', refresh));
        })();
    </script>{{-- blade-formatter-enable --}}
</div>
