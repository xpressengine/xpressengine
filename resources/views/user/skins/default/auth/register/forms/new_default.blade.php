@php
    use Xpressengine\Config\ConfigManager;
    use Xpressengine\User\UserHandler;
    use App\Facades\XeFrontend;

    /**
     * @var \Xpressengine\User\PasswordValidator $passwordValidator
     */
    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
@endphp

@inject('passwordValidator', 'xe.password.validator')

@include('user.skins.default.auth.register.forms._email')

@if (app(UserHandler::class)->isUseLoginId() === true)
    @include('user.skins.default.auth.register.forms._textField', [
        'fieldName' => 'login_id',
        'fieldId' => 'f-login_id',
        'fieldLabel' => xe_trans('xe::id'),
        'placeholder' => xe_trans('xe::enterId'),
    ])
@endif

@if (app(ConfigManager::class)->getVal('user.register.use_display_name') === true)
    @php
        $displayNameCaption = xe_trans(app(ConfigManager::class)->getVal('user.register.display_name_caption'));
    @endphp

    @include('user.skins.default.auth.register.forms._textField', [
        'fieldName' => 'display_name',
        'fieldId' => 'f-name',
        'fieldLabel' => $displayNameCaption,
        'placeholder' => xe_trans('xe::enterDisplayName', ['displayNameCaption' => $displayNameCaption]),
    ])
@endif

@include('user.skins.default.auth.register.forms._password')
