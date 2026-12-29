@php
    use Xpressengine\Plugin\PluginEntity;

    /** @var PluginEntity|null $relatedPlugin */
    $state = $relatedPlugin === null ? 'notInstalledYet' : ($relatedPlugin->isActivated() ? 'active' : 'inactive');
@endphp

<span class="xe-plugin-state xe-plugin-state--{{ $state }}">
    {{ xe_trans('xe::'.$state) }}
</span>
