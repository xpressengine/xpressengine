@php
    use Xpressengine\Config\ConfigManager;

    /**
     * @var \Xpressengine\User\PasswordValidator $passwordValidator
     */
    use Xpressengine\User\UserHandler;
    use App\Facades\XeFrontend;

    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
@endphp

@inject('passwordValidator', 'xe.password.validator')
@php
    /**
     * @var mixed $oldEmail
     */
    $oldEmail = old('email');
@endphp

{{-- email --}}
<div class="xu-form-group xu-form-group--large">
    <label class="xu-form-group__label" for="f-email">
        {{ xe_trans('xe::email') }}
    </label>
    <div class="xu-form-group__box">
        <input
                type="text"
                id="f-email"
                class="xe-form-control xu-form-group__control"
                placeholder="{{ xe_trans('xe::enterEmail') }}"
                name="email"
                value="{{ is_string($oldEmail) ? $oldEmail : '' }}"
                required
                data-valid-name="{{ xe_trans('xe::email') }}"
        />
    </div>
</div>

{{-- loginId --}}
@if (app(UserHandler::class)->isUseLoginId() === true)
    @php
        /**
         * @var mixed $oldLoginId
         */
        $oldLoginId = old('login_id');
    @endphp
    <div class="xu-form-group xu-form-group--large">
        <label class="xu-form-group__label" for="f-login_id">
            {{ xe_trans('xe::id') }}
        </label>
        <div class="xu-form-group__box">
            <input
                    type="text"
                    id="f-login_id"
                    class="xe-form-control xu-form-group__control"
                    placeholder="{{ xe_trans('xe::enterId') }}"
                    name="login_id"
                    value="{{ is_string($oldLoginId) ? $oldLoginId : '' }}"
                    required
                    data-valid-name="{{ xe_trans('xe::id') }}"
            />
        </div>
    </div>
@endif

{{-- display_name --}}
@if (app(ConfigManager::class)->getVal('user.register.use_display_name') === true)
    @php
        /**
         * @var mixed $oldDisplayName
         */
        $oldDisplayName = old('display_name');
    @endphp
    <div class="xu-form-group xu-form-group--large">
        <label class="xu-form-group__label"
            for="f-name">
            {{ xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption')) }}
        </label>
        <div class="xu-form-group__box">
            <input
                    type="text"
                    id="f-name"
                    class="xe-form-control xu-form-group__control"
                    placeholder="{{ xe_trans('xe::enterDisplayName', ['displayNameCaption' => xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption'))]) }}"
                    name="display_name"
                    value="{{ is_string($oldDisplayName) ? $oldDisplayName : '' }}"
                    required
                    data-valid-name="{{ xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption')) }}"
            />
        </div>
    </div>
@endif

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

{{-- blade-formatter-disable --}}<script>
    $(function () {
        $('.__xe-toggle-password').on('click', function () {
            const $self = $(this)
            const $prev = $self.prev()
            if ($prev.attr('type') === 'password') {
                $prev.attr('type', 'text')
                $self.find('i').addClass('xi-eye-off').removeClass('xi-eye')
            } else {
                $prev.attr('type', 'password')
                $self.find('i').addClass('xi-eye').removeClass('xi-eye-off')
            }
        })
    })
</script>{{-- blade-formatter-enable --}}
