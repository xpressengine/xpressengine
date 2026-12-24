@php
    /**
     * @var iterable<\Xpressengine\Plugin\PluginEntity> $plugins
     * @var 'activate'|'deactivate'|'delete' $operation
     * @var string $submitRoute
     */

    $actionLabel = xe_trans('xe::' . $operation);
    $isDelete = $operation === 'delete';
    $isActivate = $operation === 'activate';
@endphp

<form
        action="{{ route($submitRoute) }}"
        method="post"
        data-xe-plugin-selection
>
    @csrf

    <div class="xe-modal-header">
        <button
                type="button"
                class="btn-close"
                data-dismiss="xe-modal"
                aria-label="{{ xe_trans('xe::close') }}"
        >
            <i class="xi-close" aria-hidden="true"></i>
        </button>

        <strong class="xe-modal-title">
            {{ xe_trans('xe::plugin') }} {{ $actionLabel }}
        </strong>
    </div>

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">
            <p class="xe-lypop-plugin-text">
                @if ($isActivate)
                    {{ xe_trans('xe::confirmActivatePlugin') }}
                @elseif ($isDelete)
                    {{ xe_trans('xe::descDeletePlugin') }}<br>
                    {{ xe_trans('xe::confirmDelete') }}
                @else
                    {{ xe_trans('xe::confirmDeactivatePlugin') }}<br>
                    {{ xe_trans('xe::cautionDeactivatePlugin') }}
                @endif
            </p>

            @if ($isDelete)
                <hr>
            @endif

            <div class="xe-lypop-plugin-check version">
                @foreach ($plugins as $plugin)
                    @php
                        $pluginId = $plugin->getId();
                        $isActive = (bool) $plugin->isActivated();
                        $disabled = !$isDelete && $isActive === $isActivate;
                    @endphp

                    <label class="xe-label">
                        <input
                                type="checkbox"
                                @if ($disabled)
                                    disabled
                                @else
                                    class="__xe_select-plugin"
                                name="pluginId[]"
                                value="{{ $pluginId }}"
                                @endif
                                checked
                        >
                        <span class="xe-input-helper"></span>

                        <span class="xe-label-text">
                            <span>{{ $plugin->getTitle() }}</span>
                            <b>({{ $pluginId }})</b>

                            @if ($disabled)
                                {{ xe_trans($isActive ? 'xe::alreadyActivated' : 'xe::alreadyDeactivated') }}
                            @elseif ($isDelete && $isActive)
                                {{ xe_trans('xe::activatedPlugin') }}
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>

            @if ($isDelete)
                <div>
                    <label>
                        <input type="checkbox" name="force" value="1" checked>
                        <span>
                            {{ xe_trans('xe::descDeleteActivatedPlugin') }}
                            {{ xe_trans('xe::checkToRemove') }}
                        </span>
                    </label>
                </div>
            @endif
        </div>
    </div>

    <div class="xe-modal-footer">
        <button
                type="button"
                class="xe-btn xe-btn-secondary"
                data-dismiss="xe-modal"
        >
            {{ xe_trans('xe::cancel') }}
        </button>

        <button type="submit" class="xe-btn xe-btn-primary">
            {{ $actionLabel }}
        </button>
    </div>
</form>
