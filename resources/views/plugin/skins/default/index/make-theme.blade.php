@php
    use Xpressengine\Plugin\PluginEntity;

    /**
     * @var array<string, PluginEntity> $plugins
     * @var PluginEntity $plugin
     */
@endphp

<form
        action="{{ route('settings.plugins.manage.make.theme') }}"
        method="post"
>
    @csrf
    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::theme').' '.xe_trans('xe::create')])
    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">

            @include('plugin.skins.default.index._componentFields', [
                'componentType' => 'theme',
                'componentLabel' => xe_trans('xe::theme'),
            ])

            @include('common._modalOptionsToggle')
            @include('plugin.skins.default.index._componentOptions', [
                'componentType' => 'theme',
                'componentClass' => 'Theme',
            ])
        </div>
    </div>
    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::create')])
</form>

@include('common._modalOptionsScript')