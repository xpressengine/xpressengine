@php
    use Illuminate\Support\Arr;
    use Xpressengine\Plugin\PluginEntity;
    use Xpressengine\Plugin\PluginHandler;

    /**
     * @var PluginEntity $item
     * @var PluginHandler $handler
     * @var array<string, array<string, mixed>> $unresolvedComponents
     * @var string $cId
     * @var mixed $info
     * @var string $pluginId
     */
    $pluginId = $item->getId();

    /**
     * @var array<string, mixed>|null $first
     */
    $first = Arr::first($item->getAuthors() ?? []);
@endphp

<li @class(['list-group-item', 'off' => !$item->isActivated()])>
    <div class="list-group-item-checkbox">
        <label class="xe-label">
            <input
                    type="checkbox"
                    value="{{ $pluginId }}"
                    class="__xe_checkbox"
            />
            <span class="xe-input-helper"></span>
            <span class="xe-label-text xe-sr-only">
                체크박스
            </span>
        </label>
    </div>

    <div class="left-group">
        <span class="plugin-title">
            {{ $item->getTitle() }}
        </span>
        <dl>
            <dt class="sr-only">
                version
            </dt>
            <dd>
                Version {{ $item->getVersion() }}
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::author') }}
            </dt>
            <dd>By
                @if ($first)
                    <a
                            href="{{ array_get($first, 'homepage', array_get($first, 'email')) }}"
                            target="_blank"
                            rel="noopener"
                    >
                        {{ array_get($first, 'name', '') }}
                    </a>
                @endif
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::installPath') }}
            </dt>
            <dd>
                plugins/{{ $pluginId }}
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::pluginDetails') }}
            </dt>
            <dd>
                <a
                        href="{{ route('settings.plugins.show', array_merge([$pluginId], request()->all())) }}"
                >
                    {{ xe_trans('xe::viewDetails') }}
                </a>
            </dd>
        </dl>
        <p class="ellipsis">
            {{ $item->getDescription() }}
        </p>

        @include('plugin.skins.default.common.pluginRelations')

        @if (array_has($unresolvedComponents, $pluginId))
            <hr>
            <div
                    class="alert alert-warning"
                    role="alert"
                    style="margin-top:10px;"
            >
                <p>
                    <i class="xi-info-o txt_red"></i>
                    {{ xe_trans('xe::componentNotRegisteredProperly') }}
                </p>

                <ul class="list-unstyled">
                    @foreach (array_get($unresolvedComponents, $pluginId) as $cId => $info)
                        {{ $cId }}
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!$item->isAllowVersion())
            <hr>
            <div class="notice notice-warning notice-warning-bg" role="alert">
                <p>
                    {!! xe_trans('xe::pluginRequiredVerHigherThanCurrentCore', [
                        'ver' => preg_replace('/[^0-9\.]/', '', $item->requireCoreVersion()),
                        'action' =>
                            '<a href="https://github.com/xpressengine/xpressengine/releases" target="_blank">' .
                            xe_trans('xe::coreUpdate') .
                            '</a>',
                    ]) !!}
                </p>

                <button type="button" class="notice__button-close">
                    <i class="xi-close-thin"></i>
                    <span class="sr-only">notice 닫기</span>
                </button>
            </div>
        @endif

        @if ($item->isActivated() && $item->needUpdateInstall())
            <form
                    id="update"
                    method="POST"
                    action="{{ route('settings.plugins.update', [$pluginId]) }}"
                    accept-charset="UTF-8"
                    role="form"
                    style="display: inline;"
            >
                @csrf
                @method('PUT')

                <div class="alert alert-danger" role="alert">
                    <i class="xi-info-o txt_red"></i>{{ xe_trans('xe::pluginIsChanged') }}
                    <a
                            href="#"
                            onclick="$(this).closest('form').submit();return false;"
                            class="__xe_btn-update-plugin alert-link"
                    >
                        {{ xe_trans('xe::applyUpdateNow') }}
                    </a>
                </div>
            </form>
        @endif
    </div>

    <div class="btn-right form-inline">
        @if ($item->isActivated())
            <button
                    type="button"
                    data-url="{{ route('settings.plugins.manage.deactivate') }}"
                    class="xe-btn __xe_deactivate_plugin"
                    data-plugin-id="{{ $pluginId }}"
            >
                {{ xe_trans('xe::deactivation') }}
            </button>

            @if ($item->getSettingsURI() !== null)
                <a
                        class="xe-btn xe-btn-positive-outline"
                        href="{{ $item->getSettingsURI() }}"
                >
                    {{ xe_trans('xe::settings') }}
                </a>
            @endif
        @else
            <button
                    type="button"
                    data-url="{{ route('settings.plugins.manage.activate') }}"
                    class="xe-btn xe-btn-positive-outline __xe_activate_plugin"
                    data-plugin-id="{{ $pluginId }}"
                    @disabled(array_key_exists($pluginId, $handler->getErrors()))
            >
                {{ xe_trans('xe::activation') }}
            </button>

            <button
                    type="button"
                    data-url="{{ route('settings.plugins.manage.delete') }}"
                    class="xe-btn xe-btn-danger-outline __xe_remove_plugin"
                    data-plugin-id="{{ $pluginId }}"
            >
                {{ xe_trans('xe::delete') }}
            </button>
        @endif

        @if ($item->isPrivate())
            <form
                    id="update"
                    method="POST"
                    action="{{ route('settings.plugins.renew', [$pluginId]) }}"
                    accept-charset="UTF-8"
                    role="form"
                    style="display: inline;"
            >
                @csrf
                @method('PUT')

                <button type="submit" class="xe-btn xe-btn-warning-outline">
                    {{ xe_trans('xe::dependenciesUpdate') }}
                </button>
            </form>
        @endif
    </div>
</li>
