@php
    /**
     * @var \App\Http\Sections\ToggleMenuSection $toggleMenuSection
     */
@endphp

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <h3>
                            {{ xe_trans('xe::userToggleMenu') }}
                        </h3>
                        <p class="help-block">
                            {{ xe_trans('xe::userToggleMenuDescription') }}
                        </p>
                    </div>
                    <div class="panel-body">
                        {!! $toggleMenuSection !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
