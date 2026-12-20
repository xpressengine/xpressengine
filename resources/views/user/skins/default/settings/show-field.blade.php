@php
    /**
     * @var string $id
     */
    /**
     * @var \Xpressengine\DynamicField\AbstractType $fieldType
     */
    /**
     * @var \Xpressengine\User\Models\User $user
     */
@endphp

<a
        class="setting-detail-content-{{ $id }}"
        href="{{ route('user.settings.additions.edit', ['field' => $id]) }}"
        data-toggle="xe-page"
        data-target=".__xe_settingAddition-{{ $id }} .setting-detail"
        data-callback="openSetting"
>
    <div class="setting-left">
        <div class="form-group has-feedback">
            {!! $fieldType->getSkin()->show($user->toArray()) !!}
        </div>
    </div>
</a>
