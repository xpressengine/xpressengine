@php
    /**
     * @var array<string, \Xpressengine\Plugin\PluginEntity> $plugins
     * @var \Xpressengine\Plugin\PluginEntity $plugin
     * @var array<string, class-string> $targets
     * @var string $key
     * @var class-string $class
     * @var mixed $name
     */
@endphp

<form action="{{ route('settings.plugins.manage.make.skin') }}" method="post">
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
            {{ xe_trans('xe::skin') }}
            {{ xe_trans('xe::create') }}
        </strong>
    </div>

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">

            <div class="input-group">
                <label>
                    {{ xe_trans('xe::plugin') }}
                </label>

                <select name="plugin" class="form-control">
                    @foreach ($plugins as $plugin)
                        <option value="{{ $plugin->getId() }}">
                            {{ $plugin->getTitle() }}
                        </option>
                    @endforeach
                </select>

                <p class="help-block">
                    {{ xe_trans('xe::selectPluginWillLocated', ['name' => xe_trans('xe::skin')]) }}
                </p>
            </div>
            <div class="input-group">
                <label>
                    {{ xe_trans('xe::skin') }} {{ xe_trans('xe::name') }}
                </label>

                <input
                        type="text"
                        class="form-control"
                        name="name"
                        placeholder="my_skin"
                />
                <p class="help-block"></p>
            </div>
            <div class="input-group">
                <label>
                    {{ xe_trans('xe::target') }} ID
                </label>

                <select name="target" class="form-control">
                    <option value="__direct">
                        {{ xe_trans('xe::directInput') }}
                    </option>

                    @foreach ($targets as $key => $class)
                        @php
                            $name = $class::getComponentInfo('name');
                        @endphp

                        <option value="{{ $key }}">
                            {{ $key . ($name ? '[' . $name . ']' : '') }}
                        </option>
                    @endforeach
                </select>
                <input
                        type="text"
                        class="form-control"
                        name="target_direct"
                />
                <p class="help-block">
                    {{ xe_trans('xe::selectTargetIDToCreateSkin') }}
                </p>
            </div>

            <p class="xe-lypop-plugin-text">
                <button
                        type="button"
                        class="btn btn-link __xe_opt-btn"
                        aria-expanded="false"
                >
                    <i class="xi-angle-right-min"></i>
                    {{ xe_trans('xe::option') }}
                </button>
            </p>
            <div
                    class="xe-lypop-plugin-check version __xe_opt-box"
                    style="display: none;"
            >

                <div class="input-group">
                    <label>
                        ID
                    </label>
                    <input
                            type="text"
                            class="form-control"
                            name="id"
                            placeholder="ex) plugin@skin"
                    />
                    <p class="help-block"></p>
                </div>
                <div class="input-group">
                    <label>
                        {{ xe_trans('xe::path') }}
                    </label>
                    <input
                            type="text"
                            class="form-control"
                            name="path"
                            placeholder="ex) Skin/MySkin"
                    />
                    <p class="help-block"></p>
                </div>
                <div class="input-group">
                    <label>
                        {{ xe_trans('xe::class') }} {{ xe_trans('xe::name') }}
                    </label>
                    <input
                            type="text"
                            class="form-control"
                            name="class"
                            placeholder="ex) MySkin"
                    />
                    <p class="help-block"></p>
                </div>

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
            {{ xe_trans('xe::create') }}
        </button>
    </div>
</form>

<script>
    jQuery(function ($) {
        $('.__xe_opt-btn')
            .off('click.xeOptions')
            .on('click.xeOptions', function () {
                const expanded = this.getAttribute('aria-expanded') !== 'true';

                this.setAttribute('aria-expanded', String(expanded));
                $(this.form).find('.__xe_opt-box').toggle(expanded);
                $(this).find('i').toggleClass('xi-angle-right-min xi-angle-down-min');
            });

        $('select[name=target]')
            .off('change.xeSkinTarget')
            .on('change.xeSkinTarget', function () {
                const direct = this.value === '__direct';
                const $input = $(this.form)
                    .find('input[name=target_direct]')
                    .prop('disabled', !direct);
                if (direct) {
                    $input.trigger('focus');
                }
            });
    });
</script>
