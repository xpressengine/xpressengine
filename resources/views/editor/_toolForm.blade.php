@php
    use App\Facades\XeFrontend;

    /**
     * @var string|null $instanceId
     * @var bool $inherit
     * @var array<string, array{
     *     class: class-string<\Xpressengine\Editor\AbstractTool>,
     *     activated: bool
     * }> $items
     */
    $isInstance = $instanceId !== null;
    $toolControlPrefix = $isInstance ? 'editor-tool-toggle-' : 'global-editor-tool-toggle-';

    XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')
        ->appendTo('head')
        ->load();
@endphp

<div class="panel-group" role="tablist" aria-multiselectable="true">
    <div class="panel">
        <div class="panel-heading">
            <div class="pull-left">
                <h3 class="panel-title">
                    {{ xe_trans('xe::addTools') }}
                </h3>
            </div>
        </div>
        <div class="panel-collapse collapse in">
            <form
                    method="post"
                    @if ($isInstance)
                        id="f-editor-tool"
                    @endif
                    action="{{ $isInstance ? route('settings.editor.setting.tool', $instanceId) : route('settings.editor.global.tool') }}"
            >
                @csrf
                <div class="panel-body">
                    <div class="panel">
                        @if ($isInstance)
                            <label>
                                <input
                                        type="checkbox"
                                        class="__xe_inherit"
                                        name="inherit"
                                        @checked($inherit)
                                />
                                {{ xe_trans('xe::inheritMode') }}
                            </label>
                        @endif
                        <ul class="list-group item-setting">
                            @foreach ($items as $id => $item)
                                @include('editor._toolItem', [
                                    'toolSettingsUri' => $isInstance ? $item['class']::getInstanceSettingURI($instanceId) : null,
                                ])
                            @endforeach
                        </ul>
                    </div>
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
    $(function () {
        $('.item-setting')
            .sortable({
                handle: '.handler',
                cancel: '',
            })
            .disableSelection();
    });
</script>
