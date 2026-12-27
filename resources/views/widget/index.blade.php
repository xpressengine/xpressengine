@php
    /**
     * @var \Xpressengine\Widget\HttpSections\WidgetSection $widgetSectionView
     */
@endphp

<div class="row">
    <div class="col-md-11 col-md-offset-1">
        <div class="panel panel-default">
            {!! $widgetSectionView !!}
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-11 col-md-offset-1">
        <div class="panel panel-default">
            <textarea id="__xe_content"></textarea>
        </div>
    </div>
</div>
