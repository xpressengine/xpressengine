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

        <button type="button" class="xu-form-group__icon __xe-toggle-password">
            <i class="xi-eye"></i>
        </button>
    </div>
</div>

@if (app(\Xpressengine\Config\ConfigManager::class)->getVal('user.register.use_password_confirm') === true)
    <div class="xu-form-group xu-form-group--large">
        <label class="xu-form-group__label" for="f-password-confirm">
            {{ xe_trans('xe::passwordConfirm') }}
        </label>

        <div class="xu-form-group__box xu-form-group__box--icon-right">
            <input
                    type="password"
                    id="f-password-confirm"
                    class="xe-form-control xu-form-group__control"
                    placeholder="{{ xe_trans('xe::enterPasswordConfirmation') }}"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    data-valid-name="{{ xe_trans('xe::passwordConfirm') }}"
            />

            <button type="button" class="xu-form-group__icon __xe-toggle-password">
                <i class="xi-eye"></i>
            </button>
        </div>
    </div>
@endif

<script>
    $(function () {
        $('.__xe-toggle-password').on('click', function () {
            const $self = $(this);
            const $prev = $self.prev();

            if ($prev.attr('type') === 'password') {
                $prev.attr('type', 'text');
                $self
                    .find('i')
                    .addClass('xi-eye-off')
                    .removeClass('xi-eye');
            } else {
                $prev.attr('type', 'password');
                $self
                    .find('i')
                    .addClass('xi-eye')
                    .removeClass('xi-eye-off');
            }
        });
    });
</script>
