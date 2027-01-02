{{-- password --}}
<div class="xu-form-group xu-form-group--large">
    <label class="xu-form-group__label" for="f-password">
        {{ xe_trans('xe::password') }}
    </label>

    <div class="xu-form-group__box xu-form-group__box--icon-right">
        <input
                type="password"
                id="f-password"
                class="xe-form-control xu-form-group__control"
                placeholder="{{ xe_trans('xe::enterPassword') }}"
                name="password"
                autocomplete="new-password"
                required
                data-valid-name="{{ xe_trans('xe::password') }}"
        />

        <button
                type="button"
                class="xu-form-group__icon __xe-toggle-password"
                aria-label="{{ xe_trans('xe::showPassword') }}"
                aria-controls="f-password"
                aria-pressed="false"
        >
            <i class="xi-eye" aria-hidden="true"></i>
        </button>
    </div>
</div>

<script>
    $(function () {
        $('.__xe-toggle-password').on('click', function () {
            const $self = $(this);
            const $prev = $self.prev();

            const visible = $prev.attr('type') === 'password';
            $prev.attr('type', visible ? 'text' : 'password');
            $self.attr('aria-pressed', String(visible));
            $self.find('i').toggleClass('xi-eye-off', visible).toggleClass('xi-eye', !visible);
        });
    });
</script>
