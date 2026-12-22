@php
    use App\Facades\XeFrontend;

    /**
     * @var string $instanceId
     */
    /**
     * @var bool $inherit
     */
    /**
     * @var array<string, array{
     *     class: class-string<\Xpressengine\Editor\AbstractTool>,
     *     activated: bool
     * }> $items
     */
    /**
     * @var string $id
     */
    /**
     * @var array{
     *     class: class-string<\Xpressengine\Editor\AbstractTool>,
     *     activated: bool
     * } $item
     */
    /**
     * @var string|null $uri
     */

    XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')->appendTo('head')->load();
@endphp

@include('editor._title')

@include('editor._tab', ['_active' => 'tool', 'instanceId' => $instanceId])

<div
        class="panel-group"
        role="tablist"
        aria-multiselectable="true"
>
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
                    id="f-editor-tool"
                    action="{{ route('settings.editor.setting.tool', $instanceId) }}"
            >
                @csrf
                <div class="panel-body">

                    <div class="panel">
                        <label>
                            <input
                                    type="checkbox"
                                    class="__xe_inherit"
                                    name="inherit"
                                    @checked($inherit)
                            />
                            {{ xe_trans('xe::inheritMode') }}
                        </label>
                        <ul class="list-group item-setting">
                            @foreach ($items as $id => $item)
                                @php
                                    /**
                                     * @var string $toolControlId
                                     */
                                    $toolControlId = 'editor-tool-toggle-' . md5((string) $id);
                                    /**
                                     * @var string $toolTitleId
                                     */
                                    $toolTitleId = $toolControlId . '-label';
                                    /**
                                     * @var string $toolDescriptionId
                                     */
                                    $toolDescriptionId = $toolControlId . '-description';
                                @endphp
                                <li class="list-group-item">
                                    <button type="button" class="btn handler"><i
                                            class="xi-drag-vertical"
                                        ></i></button>
                                    <em
                                        class="item-title">{{ $item['class']::getComponentInfo('name') }}</em>
                                    <span id="{{ $toolDescriptionId }}"
                                        class="item-subtext">{{ $item['class']::getComponentInfo('description') }}</span>
                                    <div class="xe-btn-toggle pull-right">
                                        <label>
                                            <span class="sr-only">toggle</span>
                                            <input
                                                id="{{ $toolControlId }}"
                                                aria-labelledby="{{ $toolTitleId }}"
                                                aria-describedby="{{ $toolDescriptionId }}"
                                                type="checkbox"
                                                name="tools[]"
                                                value="{{ $id }}"
                                                @checked($item['activated'])
                                            >
                                            <span class="toggle"></span>
                                        </label>
                                    </div>
                                    <div class="pull-right">
                                        @if ($uri = $item['class']::getInstanceSettingURI($instanceId))
                                            <a
                                                href="{{ $uri }}">
                                                {{ xe_trans('xe::setup') }}
                                            </a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                </div>
                <div class="panel-footer">
                    <div class="pull-right">
                        <button type="submit"
                            class="btn btn-primary">
                            {{ xe_trans('xe::save') }}
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

</div>

{{-- blade-formatter-disable --}}<script>
    $(function () {
        $(".item-setting").sortable({
            handle: '.handler',
            cancel: ''
        }).disableSelection();


        const $form = $('#f-editor-tool');
        $form.find('.__xe_inherit').on('click', function () {
            const disabled = $(this).is(':checked');
            $form.find('.item-setting').find('input,select,textarea').not(this).prop('disabled', disabled);
            $('.item-setting').sortable(disabled ? 'disable' : 'enable');
        }).each(function () {
            $(this).triggerHandler('click');
        });
    });
</script>{{-- blade-formatter-enable --}}
