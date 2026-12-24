@php
    use App\Facades\XeFrontend;

    /**
     * @var string $instanceId
     * @var bool $inherit
     *
     * @var array<string, array{
     *     class: class-string<\Xpressengine\Editor\AbstractTool>,
     *     activated: bool
     * }> $items
     *
     * @var string $id
     *
     * @var array{
     *     class: class-string<\Xpressengine\Editor\AbstractTool>,
     *     activated: bool
     * } $item
     */

    XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')
        ->appendTo('head')
        ->load();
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
                                @include('editor._toolItem', [
                                    'toolControlPrefix' => 'editor-tool-toggle-',
                                    'toolSettingsUri' => $item['class']::getInstanceSettingURI($instanceId),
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

      const $form = $('#f-editor-tool');

      $form
        .find('.__xe_inherit')
        .on('click', function () {
          const disabled = $(this).is(':checked');

          $form
            .find('.item-setting')
            .find('input,select,textarea')
            .not(this)
            .prop('disabled', disabled);
          $('.item-setting').sortable(disabled ? 'disable' : 'enable');
        })
        .each(function () {
          $(this).triggerHandler('click');
        });
    });
</script>
