@php
    use Illuminate\Support\Arr;
    use Xpressengine\Plugin\PluginEntity;
    use Xpressengine\Plugin\PluginHandler;

    /**
     * @var PluginEntity $plugin
     * @var PluginHandler $handler
     * @var array<string, array<string, mixed>> $unresolvedComponents
     */
    $pluginId = $plugin->getId();
    $pluginTitle = $plugin->getTitle();
    $isActivated = $plugin->isActivated();
    $componentErrors = $unresolvedComponents[$pluginId] ?? [];

    /**
     * @var array<string, mixed>|null $firstAuthor
     */
    $firstAuthor = Arr::first($plugin->getAuthors() ?? []);
@endphp

@inject('handler', 'xe.plugin')

<li
        @class([
            'list-group-item',
            'off' => !$isActivated,
        ])
>
    <div class="list-group-item-checkbox">
        <label class="xe-label">
            <input
                    type="checkbox"
                    value="{{ $pluginId }}"
                    class="__xe_checkbox"
            />
            <span class="xe-input-helper"></span>
            <span class="xe-label-text xe-sr-only">
                {{ $pluginTitle }}
            </span>
        </label>
    </div>
    <div class="left-group">
        <span class="plugin-title">
            {{ $pluginTitle }}
        </span>

        <dl>
            <dt class="sr-only">
                version
            </dt>
            <dd>
                Version {{ $plugin->getVersion() }}
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::author') }}
            </dt>
            <dd>
                By
                @if ($firstAuthor)
                    <a href="{{ $firstAuthor['homepage'] ?? $firstAuthor['email'] ?? '' }}">
                        {{ $firstAuthor['name'] }}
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
                <a href="{{ route('settings.plugins.show', [$pluginId]) }}">
                    {{ xe_trans('xe::viewDetails') }}
                </a>
            </dd>
        </dl>
        <p class="ellipsis">
            {{ $plugin->getDescription() }}
        </p>

        @if ($componentErrors)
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
                    @foreach ($componentErrors as $componentId => $info)
                        <li>{{ $componentId }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!$plugin->isAllowVersion())
            <hr>
            <div
                    class="notice notice-warning notice-warning-bg"
                    role="alert"
            >
                <p>
                    {!! xe_trans('xe::pluginRequiredVerHigherThanCurrentCore', [
                        'ver' => preg_replace('/[^0-9\.]/', '', $plugin->requireCoreVersion()),
                        'action' =>
                            '<a href="https://github.com/xpressengine/xpressengine/releases" target="_blank">' .
                            xe_trans('xe::coreUpdate') .
                            '</a>',
                    ]) !!}
                </p>
                <button
                        type="button"
                        class="notice__button-close"
                >
                    <i class="xi-close-thin"></i>
                    <span class="sr-only">
                        notice 닫기
                    </span>
                </button>
            </div>
        @endif

        @if ($isActivated && $plugin->needUpdateInstall())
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

                <div
                        class="alert alert-danger"
                        role="alert"
                >
                    <i class="xi-info-o txt_red"></i>

                    {{ xe_trans('xe::pluginIsChanged') }}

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
        @if ($isActivated)
            <a
                    href="{{ route('settings.plugins.manage.deactivate') }}"
                    class="xe-btn __xe_deactivate_plugin"
                    data-plugin-id="{{ $pluginId }}"
            >
                {{ xe_trans('xe::deactivation') }}
            </a>

            @php
                $settingsUrl = $plugin->getSettingsURI();
            @endphp

            @if ($settingsUrl !== null)
                <a
                        class="xe-btn xe-btn-positive-outline"
                        href="{{ $settingsUrl }}"
                >
                    {{ xe_trans('xe::settings') }}
                </a>
            @endif
        @else
            <a
                    href="{{ route('settings.plugins.manage.activate') }}"
                    class="xe-btn xe-btn-positive-outline __xe_activate_plugin"
                    data-plugin-id="{{ $pluginId }}"
                    @disabled(array_key_exists($pluginId, $handler->getErrors()))
            >
                {{ xe_trans('xe::activation') }}
            </a>

            <a
                    href="{{ route('settings.plugins.manage.delete') }}"
                    class="xe-btn xe-btn-danger-outline __xe_remove_plugin"
                    data-plugin-id="{{ $pluginId }}"
            >
                {{ xe_trans('xe::delete') }}
            </a>
        @endif

        @if ($plugin->isPrivate())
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

                <button
                        type="submit"
                        class="xe-btn xe-btn-warning-outline"
                >
                    의존성 갱신
                </button>
            </form>
        @endif
    </div>
</li>
