@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var float $uploadMaxSize
     * @var float $postMaxSize
     */
@endphp

@include('editor._title')

<div class="container-fluid container-fluid--part">
    @include('editor._tab', ['_active' => 'detail', 'instanceId' => null])
</div>

<div class="container-fluid container-fluid--part">
    <div
            class="panel-group"
            role="tablist"
            aria-multiselectable="true"
    >
        <div class="panel">
            <div class="panel-heading">
                <div class="pull-left">
                    <h3 class="panel-title">
                        {{ xe_trans('xe::detailSettings') }}
                    </h3>
                </div>
            </div>
            <div class="panel-collapse collapse in">
                <form method="post" action="{{ route('settings.editor.global.detail') }}">
                    @csrf
                    <div class="panel-body">

                        @include('editor._appearance', ['allowInheritance' => false])

                        @include('editor._uploadSettings', ['allowInheritance' => false])

                    </div>
                    <div class="panel-footer">
                        <div class="pull-right">
                            <button type="submit" class="btn btn-primary">
                                {{ xe_trans('xe::save') }}
                            </button>
                        </div>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>
