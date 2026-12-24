{{-- @deprecated since 3.0.4 use instead use manage/deactivate.blade.php --}}
@php
    /**
     * @var array<string, \Xpressengine\Plugin\PluginEntity> $plugins
     * @var \Xpressengine\Plugin\PluginEntity $plugin
     */
@endphp

<form
        action="{{ route('settings.plugins.manage.deactivate') }}"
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
            {{ xe_trans('xe::plugin') }}
            {{ xe_trans('xe::deactivate') }}
        </strong>
    </div>

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">
            <p class="xe-lypop-plugin-text">
                {{ xe_trans('xe::confirmDeactivatePlugin') }} <br>
                {{ xe_trans('xe::cautionDeactivatePlugin') }}
            </p>

            <div class="xe-lypop-plugin-check version">
                @foreach ($plugins as $plugin)
                    @if (!$plugin->isActivated())
                        <label class="xe-label">
                            <input
                                    type="checkbox"
                                    disabled
                                    checked
                            />

                            <span class="xe-input-helper"></span>

                            <span class="xe-label-text">
                                <span>
                                    {{ $plugin->getTitle() }}
                                </span>

                                <b>
                                    ({{ $plugin->getId() }})
                                </b>

                                {{ xe_trans('xe::alreadyDeactivated') }}
                            </span>
                        </label>
                    @else
                        <label class="xe-label">
                            <input
                                    type="checkbox"
                                    class="__xe_select-plugin"
                                    name="pluginId[]"
                                    value="{{ $plugin->getId() }}"
                                    checked
                            />

                            <span class="xe-input-helper"></span>

                            <span class="xe-label-text">
                                <span>
                                    {{ $plugin->getTitle() }}
                                </span>

                                <b>
                                    ({{ $plugin->getId() }})
                                </b>
                            </span>
                        </label>
                    @endif
                @endforeach

            </div>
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
            {{ xe_trans('xe::deactivate') }}
        </button>
    </div>
</form>
