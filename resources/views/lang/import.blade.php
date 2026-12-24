@php
    /**
     * @var \Xpressengine\Plugin\PluginCollection $plugins
     * @var \Xpressengine\Plugin\PluginEntity $plugin
     */
@endphp

<form action="{{ route('settings.lang.import') }}" method="post">
    @csrf
    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::multiLang').' '.xe_trans('xe::import')])

    <div class="xe-modal-body">
        <div class="xe-lypop-plugin">

            <p class="xe-lypop-plugin-text">
                <i class="xi-info"></i>
                {{ xe_trans('xe::applyMultiLangInFileToSystem') }}
            </p>

            <div class="input-group">
                <label>
                    {{ xe_trans('xe::target') }}
                </label>

                <select name="name" class="form-control">
                    <option value="xe">
                        XE Core
                    </option>

                    @foreach ($plugins as $plugin)
                        <option value="{{ $plugin->getId() }}">
                            {{ $plugin->getTitle() }}
                        </option>
                    @endforeach
                </select>

                <p class="help-block"></p>
            </div>

            <div class="checkbox">
                <label>
                    <input
                            type="checkbox"
                            name="force"
                            value="1"
                    /> {{ xe_trans('xe::ifCheckOverwriteLangContents') }}
                </label>
            </div>

            @include('common._modalOptionsToggle')

            <div
                    class="xe-lypop-plugin-check version __xe_opt-box"
                    style="display: none;"
            >

                <div class="input-group">
                    <label>
                        {{ xe_trans('xe::path') }}
                    </label>

                    <input
                            type="text"
                            class="form-control"
                            name="path"
                            placeholder="ex) path/to/dir"
                    />

                    <p class="help-block">
                        {{ xe_trans('xe::enterPathFromRootWhenFileInSpecificPath') }}
                    </p>
                </div>

            </div>
        </div>
    </div>

    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::apply')])
</form>

@include('common._modalOptionsScript')
