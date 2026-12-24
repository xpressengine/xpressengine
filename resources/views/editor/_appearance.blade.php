<div class="panel">
    <div class="panel-heading">
        <div class="pull-left">
            <h4 class="panel-title">
                {{ xe_trans('xe::defaultSettings') }}
            </h4>
        </div>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::editorHeight') }}

                            <small>
                                {{ xe_trans('xe::unit') }}: px
                            </small>
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('height')])
                        @endif
                    </div>
                    <div class="input-group">
                        <input
                                type="text"
                                class="form-control"
                                name="height"
                                value="{{ $config->get('height') }}"
                        />
                        <span class="input-group-addon">
                            px
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::fontSize') }}

                            <small>
                                {{ xe_trans('xe::explainFontSize') }}
                            </small>
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('fontSize')])
                        @endif
                    </div>
                    <input
                            type="text"
                            class="form-control"
                            name="fontSize"
                            value="{{ $config->get('fontSize') }}"
                    />
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::fontFamily') }}

                            <small>
                                {{ xe_trans('xe::explainFontFamily') }}
                            </small>
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('fontFamily')])
                        @endif
                    </div>
                    <input
                            type="text"
                            class="form-control"
                            name="fontFamily"
                            value="{{ $config->get('fontFamily') }}"
                            placeholder="Ex) Tahoma, Geneva, sans-serif"
                    />
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            CSS
                            <small>
                                {{ xe_trans('xe::explainStylesheet') }}
                            </small>
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('stylesheet')])
                        @endif
                    </div>
                    <input
                            type="text"
                            class="form-control"
                            name="stylesheet"
                            value="{{ $config->get('stylesheet') }}"
                            placeholder="Ex) plugin/myplugin/assets/some.css"
                    />
                </div>
            </div>
        </div>

    </div>
</div>
