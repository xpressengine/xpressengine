@php
    /**
     * @var \Xpressengine\Widget\Models\WidgetBox $widgetbox
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::dashBoard') }}
    </h2>
@endsection

@section('page_description')
@endsection

{{ uio('widgetbox', ['id' => $widgetbox->id, 'link' => xe_trans('xe::editDashboard')]) }}
