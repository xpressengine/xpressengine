@section('page_title')
    <h2>
        {{ xe_trans('xe::defaultSettings') }}
    </h2>
@endsection

@section('page_description')
    <small>
        {!! xe_trans('xe::siteDefaultSettingsDescription') !!}
    </small>
@endsection

@include('settings.site-settings-form')
