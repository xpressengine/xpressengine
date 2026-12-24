@php
    /**
     * @var \Xpressengine\Skin\HttpSections\SkinSection $authSkinSection
     * @var \Xpressengine\Skin\HttpSections\SkinSection $settingsSkinSection
     * @var \Xpressengine\Skin\HttpSections\SkinSection $profileSkinSection
     */
@endphp

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::userSingUpLoginSkin') }}
                            </h3>
                        </div>
                        <div class="pull-right">
                            @include('common._panelToggle', ['panelId' => 'collapseOne', 'panelLabel' => 'fold'])
                        </div>
                    </div>
                    <div id="collapseOne" class="panel-collapse collapse in">
                        {!! $authSkinSection !!}
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::myPageSkin') }}
                            </h3>
                        </div>
                        <div class="pull-right">
                            @include('common._panelToggle', ['panelId' => 'collapseTwo', 'panelLabel' => 'fold'])
                        </div>
                    </div>
                    <div id="collapseTwo" class="panel-collapse collapse in">
                        {!! $settingsSkinSection !!}
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::profileSkin') }}
                            </h3>
                        </div>
                        <div class="pull-right">
                            @include('common._panelToggle', ['panelId' => 'collapseThree', 'panelLabel' => 'fold'])
                        </div>
                    </div>
                    <div id="collapseThree" class="panel-collapse collapse in">
                        {!! $profileSkinSection !!}
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
