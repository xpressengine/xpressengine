@php
    /**
     * @var object $extension
     * @var \Xpressengine\Plugin\PluginHandler $pluginHandler
     * @var \Xpressengine\Plugin\PluginEntity|null $extensionEntity
     */
    $extensionEntity = $pluginHandler->getPlugin(data_get($extension, 'plugin_id'));
    /**
     * @var bool $isPurchased
     */
    $isPurchased = (bool) data_get($extension, 'is_purchased');
    /**
     * @var bool $isFree
     */
    $isFree = (bool) data_get($extension, 'is_free');
    /**
     * @var bool $isInstalled
     */
    $isInstalled = $extensionEntity !== null;
    /**
     * @var bool $isActivated
     */
    $isActivated = $isInstalled && $extensionEntity->isActivated();
@endphp

<li @if ($isActivated) class="active" @endif>
    <a
            href="{{ route('settings.plugins.detail', ['pluginId' => data_get($extension, 'plugin_id')]) }}"
            data-toggle="xe-page-modal"
            aria-label="{{ $extension->title }} {{ xe_trans('xe::pluginDetails') }}"
    >
        <span class="blind">
            카드 이미지
        </span>
        <div class="list-card__image">
            <div
                    class="list-card__image-content"
                    style="background-image: url({{ $extension->icon }})"
            ></div>
            @if ($isPurchased)
                <span class="list-card__badge list-card__badge--purchased"
                        title="{{ xe_trans('xe::purchased') }}"
                ><i class="xi-check"></i> {{ xe_trans('xe::purchased') }}</span>
            @elseif (!$isFree)
                <span
                    class="list-card__badge list-card__badge--paid">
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
                    <span
                        class="list-card-info__price">
                        {{ '₩ ' . number_format($extension->price) }}
                    </span>
                @endif
            </div>
            <div class="list-card-info__sub-text-box">
                <span class="list-card-info__sub-text">
                    {{ $extension->author }}
                </span>
                <span
                    class="list-card-info__sub-text">
                    {{ $extension->category_titles[0] ?? '' }}
                </span>
            </div>
        </div>
    </a>
    <div class="list-card-footer">
        <div class="list-card-download" title="{{ xe_trans('xe::downloads') }}">
            <i class="xi-download"></i>
            <span
                class="list-card-download__text">
                {{ number_format($extension->downloadeds) }}
            </span>
        </div>
        <div class="list-card-button-box">
            @if ($isInstalled)
                @if ($isActivated)
                    <a
                            href="{{ route('settings.plugins.manage.deactivate') }}"
                            class="xu-button xu-button--default admin-button--disabled __xe_deactivate_plugin"
                            data-plugin-id="{{ $extensionEntity->getId() }}"
                    >
                        {{ xe_trans('xe::deactivation') }}
                    </a>
                @else
                    <a
                            href="{{ route('settings.plugins.manage.activate') }}"
                            class="xu-button xu-button--default admin-button--active __xe_activate_plugin"
                            data-plugin-id="{{ $extensionEntity->getId() }}"
                    >
                        {{ xe_trans('xe::activation') }}
                    </a>
                @endif
            @else
                @if ($isPurchased || $isFree)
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
            @endif
        </div>
    </div>
</li>
