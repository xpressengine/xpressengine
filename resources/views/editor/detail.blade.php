@php
    /**
     * @var string $instanceId
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var float $uploadMaxSize
     * @var float $postMaxSize
     */
@endphp

@include('editor._title')

@include('editor._tab', ['_active' => 'detail', 'instanceId' => $instanceId])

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

                <small>
                    <a href="{{ route('settings.editor.global.detail') }}" target="_blank">
                        {{ xe_trans('xe::moveToParentSettingPage') }}
                    </a>
                </small>
            </div>
        </div>
        <div class="panel-collapse collapse in">
            <form
                    method="post"
                    id="f-editor-setting"
                    action="{{ route('settings.editor.setting.detail', $instanceId) }}"
            >
                @csrf
                <div class="panel-body">

                    @include('editor._appearance', ['allowInheritance' => true])

                    @include('editor._uploadSettings', ['allowInheritance' => true])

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

<script>
    window.jQuery(function ($) {
        $('#f-editor-setting')
            .find('.__xe_inherit')
            .on('click', function () {
                const $group = $(this).closest('.form-group');

                $group
                    .find('input,select,textarea')
                    .not(this)
                    .prop('disabled', $(this).is(':checked'));
            })
            .each(function () {
                $(this).triggerHandler('click');
            });
    });
</script>
