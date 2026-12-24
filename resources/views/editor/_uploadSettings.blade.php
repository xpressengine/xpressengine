<div class="panel">
    <div class="panel-heading">
        <div class="pull-left">
            <h4 class="panel-title">
                {{ xe_trans('xe::file') }}
            </h4>
        </div>
    </div>
    <div class="panel-body">
        <div class="row">
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::enableUpload') }}

                            @if ($allowInheritance)
                                <small>
                                    {{ xe_trans('xe::explainEnableUpload') }}
                                </small>
                            @endif
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => $config->getPure('uploadActive') === null])
                        @endif
                    </div>

                    @if ($allowInheritance)
                        <select name="uploadActive" class="form-control">
                            <option value="1" @selected($config->get('uploadActive'))>
                                {{ xe_trans('xe::use') }}
                            </option>
                            <option value="0" @selected(!$config->get('uploadActive'))>
                                {{ xe_trans('xe::disuse') }}
                            </option>
                        </select>
                    @else
                        <label>
                            <input
                                    type="checkbox"
                                    name="uploadActive"
                                    value="1"
                                    @checked($config->get('uploadActive'))
                            />
                            {{ xe_trans('xe::explainEnableUpload') }}
                        </label>
                    @endif
                </div>
            </div>
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::availableExtension') }}

                            <small>
                                {{ xe_trans('xe::explainAvailableExtension') }}
                            </small>
                        </label>

                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('extensions')])
                        @endif
                    </div>

                    <input
                            type="text"
                            class="form-control"
                            name="extensions"
                            value="{{ $config->get('extensions') }}"
                    />
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::maxFileSize') }}

                            <small>
                                {{ xe_trans('xe::descMaxFileSize') }}
                            </small>
                        </label>

                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => !$config->getPure('fileMaxSize')])
                        @endif
                    </div>
                    <div class="input-group">
                        <input
                                type="text"
                                class="form-control"
                                name="fileMaxSize"
                                value="{{ $config->get('fileMaxSize') }}"
                        />
                        <span class="input-group-addon">
                            MB
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-sm-6">
                <div class="form-group">
                    <div class="clearfix">
                        <label>
                            {{ xe_trans('xe::attachMaxSize') }}

                            <small>
                                {{ xe_trans('xe::descAttachMaxSize') }}
                            </small>
                        </label>
                        @if ($allowInheritance)
                            @include('editor._inherit', ['inherited' => $config->getPure('attachMaxSize') === null])
                        @endif
                    </div>
                    <div class="input-group">
                        <input
                                type="text"
                                class="form-control"
                                name="attachMaxSize"
                                value="{{ $config->get('attachMaxSize') }}"
                        />
                        <span class="input-group-addon">
                            MB
                        </span>
                    </div>
                </div>
            </div>
            @include('editor._uploadLimits')
        </div>
    </div>
</div>
