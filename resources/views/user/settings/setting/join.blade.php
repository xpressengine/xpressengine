@php
    /**
     * @var \Xpressengine\Config\ConfigEntity $config
     */
@endphp

<div class="row">
    <div class="col-sm-12">
        <div class="panel-group">
            <form
                    id="fSetting"
                    class="form"
                    method="post"
                    action="{{ route('settings.user.setting.join') }}"
            >
                @csrf

                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::joinSettings') }}
                            </h3>
                        </div>
                    </div>

                    <div class="panel-body">
                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::permitSignUp') }}
                            </label>
                            <div class="list-group-item">
                                <div class="radio">
                                    <label>
                                        <input
                                                type="radio"
                                                name="joinable"
                                                value="true"
                                                @checked($config->get('joinable'))
                                        /> {{ xe_trans('xe::allow') }}
                                    </label>
                                    <label>
                                        <input
                                                type="radio"
                                                name="joinable"
                                                value="false"
                                                @checked(!$config->get('joinable'))
                                        /> {{ xe_trans('xe::deny') }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                {{ xe_trans('xe::emailConfirm') }}
                            </label>
                            {{-- <p></p> --}}
                            <div class="list-group-item">
                                <div class="radio">
                                    <label>
                                        <input
                                                type="radio"
                                                name="guard_forced"
                                                value="true"
                                                @checked($config->get('guard_forced'))
                                        />
                                        {{ xe_trans('xe::use') }}
                                    </label>

                                    <label>
                                        <input
                                                type="radio"
                                                name="guard_forced"
                                                value="false"
                                                @checked(!$config->get('guard_forced'))
                                        />
                                        {{ xe_trans('xe::disuse') }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                회원가입 폼양식
                            </label>
                            <div class="list-group-item">
                                @include('user.settings.setting.forms')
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
                </div>
            </form>
        </div>
    </div>
</div>
