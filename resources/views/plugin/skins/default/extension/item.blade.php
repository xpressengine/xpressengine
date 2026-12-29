@php
    use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
    use Xpressengine\Plugin\PluginEntity;

    /**
     * @var object $extension
     * @var PluginDependencyGraph $dependencyGraph
     * @var PluginEntity|null $extensionEntity
     */

    $pluginId = data_get($extension, 'plugin_id');
    $extensionEntity = $dependencyGraph->plugin($pluginId);

    $isPurchased = (bool) data_get($extension, 'is_purchased');
    $isFree = (bool) data_get($extension, 'is_free');

    $isInstalled = $extensionEntity !== null;
    $isActivated = $isInstalled && $extensionEntity->isActivated();
@endphp

<li
        @class(['active' => $isActivated])
>
    <a
            href="{{ route('settings.plugins.detail', ['pluginId' => $pluginId]) }}"
            data-toggle="xe-page-modal"
            class="list-card__link"
            aria-label="{{ $extension->title }} {{ xe_trans('xe::pluginDetails') }}"
    >
        <span class="blind">
            카드 이미지
        </span>
        <div class="list-card__image">
            <div class="list-card__image-content" @style(['background-image: url('.e($extension->icon).')'])></div>

            @if ($isPurchased)
                <span
                        class="list-card__badge list-card__badge--purchased"
                        title="{{ xe_trans('xe::purchased') }}"
                >
                    <i class="xi-check"></i>
                    {{ xe_trans('xe::purchased') }}
                </span>
            @elseif (!$isFree)
                <span class="list-card__badge list-card__badge--paid">
                    {{ xe_trans('xe::charge') }}
                </span>
            @endif
        </div>
        <div class="list-card__search-icon">
            <i class="xi-search"></i>
        </div>
        <div class="list-card-info">
            <div class="list-card-info__title-box">
                <p class="list-card-info__title">
                    {{ $extension->title }}
                </p>
                @if ($extension->price > 0)
                    <span class="list-card-info__price">
                        {{ '₩ ' . number_format($extension->price) }}
                    </span>
                @endif
            </div>
            <div class="list-card-info__sub-text-box">
                <span class="list-card-info__sub-text">
                    {{ $extension->author }}
                </span>
                <span class="list-card-info__sub-text">
                    {{ $extension->category_titles[0] ?? '' }}
                </span>
            </div>
        </div>
    </a>
    <div class="list-card__dependencies">
        @if ($isInstalled)
            @include('plugin.skins.default.common.pluginRelations')
        @else
            @include('plugin.skins.default.common.storeRequirements', [
                'storePluginItem' => $extension,
            ])
        @endif
    </div>
    <div class="list-card-footer">
        <div class="list-card-download" title="{{ xe_trans('xe::downloads') }}">
            <i class="xi-download"></i>
            <span class="list-card-download__text">
                {{ number_format($extension->downloadeds) }}
            </span>
        </div>

        <div class="list-card-button-box">
            @if ($isActivated)
                <a
                        href="{{ route('settings.plugins.manage.deactivate') }}"
                        class="xu-button xu-button--default admin-button--disabled __xe_deactivate_plugin"
                        data-plugin-id="{{ $extensionEntity->getId() }}"
                >
                    {{ xe_trans('xe::deactivation') }}
                </a>
            @elseif ($isInstalled)
                <a
                        href="{{ route('settings.plugins.manage.activate') }}"
                        class="xu-button xu-button--default admin-button--active __xe_activate_plugin"
                        data-plugin-id="{{ $extensionEntity->getId() }}"
                >
                    {{ xe_trans('xe::activation') }}
                </a>
            @elseif ($isPurchased || $isFree)
                <button
                        type="button"
                        class="plugin-install xu-button xu-button--primary admin-button--active"
                        data-target="{{ $extension->plugin_id }}"
                >
                    {{ xe_trans('xe::installNow') }}
                </button>
            @else
                <a
                        href="{{ data_get($extension, 'link') }}"
                        class="xu-button xu-button--warning admin-button--active"
                        target="_blank"
                        rel="noopener"
                >
                    {{ xe_trans('xe::buying') }}
                </a>
            @endif
        </div>
    </div>
</li>
