@php
    use App\Facades\XeFrontend;

    /**
     * @var \Xpressengine\User\Models\Term $term
     */

    XeFrontend::css('assets/core/xe-ui/css/xe-ui-without-base.css')->load();
@endphp

<div class="container-fluid container-fluid--part">
    <div class="panel-group">
        <div class="panel">
            <form
                    method="post"
                    action="{{ route('settings.user.setting.terms.update', $term->id) }}"
            >
                @csrf
                @method('PUT')
                <div class="panel-heading">
                    <div class="pull-left">
                        <h3 class="panel-title">
                            {{ xe_trans('xe::termsSettings') }}
                        </h3>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="panel">
                        <div class="panel-body">
                            <div class="form-group">
                                <label>
                                    {{ xe_trans('xe::title') }}
                                </label>
                                {!! uio('langText', ['langKey' => $term->title, 'name' => 'title']) !!}
                            </div>
                            <div class="form-group">
                                <label class="xu-label-checkradio">
                                    <input
                                            type="radio"
                                            name="is_require"
                                            value="require"
                                            @checked($term->isRequire() === true)
                                    />
                                    <span class="xu-label-checkradio__helper"></span>
                                    <span class="xu-label-checkradio__text">
                                        필수 약관
                                    </span>
                                </label>
                                <label class="xu-label-checkradio">
                                    <input
                                            type="radio"
                                            name="is_require"
                                            value="optional"
                                            @checked($term->isRequire() === false)
                                    />
                                    <span class="xu-label-checkradio__helper"></span>
                                    <span class="xu-label-checkradio__text">
                                        선택 약관
                                    </span>
                                </label>
                            </div>
                            <div class="form-group">
                                <label>
                                    {{ xe_trans('xe::description') }}
                                </label>
                                {!! uio('langText', ['langKey' => $term->description, 'name' => 'description']) !!}
                            </div>
                            <div class="form-group">
                                <label>
                                    {{ xe_trans('xe::content') }}
                                </label>
                                {!! uio('langTextArea', ['langKey' => $term->content, 'name' => 'content']) !!}
                                <p class="help-block">
                                    {!! xe_trans('xe::htmlSupportDescription') !!}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel-footer">
                    <div class="pull-right">
                        <button type="submit" class="btn btn-primary btn-lg">
                            {{ xe_trans('xe::save') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
