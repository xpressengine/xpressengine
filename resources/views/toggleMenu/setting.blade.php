@php
    use Illuminate\Support\Js;
    use App\Facades\XeFrontend;

    /**
     * @var string $typeIdable
     * @var string|null $instanceId
     * @var string $type
     * @var bool $inherit
     *
     * @var array<array-key, array{
     *     item: class-string<\Xpressengine\ToggleMenu\AbstractToggleMenu>|int,
     *     activated: bool
     * }> $items
     *
     * @var array-key $key
     *
     * @var array{
     *     item: class-string<\Xpressengine\ToggleMenu\AbstractToggleMenu>|int,
     *     activated: bool
     * } $data
     *
     * @var mixed $itemTitle
     * @var string $toggleControlId
     * @var string $toggleTitleId
     * @var string $toggleDescriptionId
     */

    XeFrontend::css('https://gitcdn.github.io/bootstrap-toggle/2.2.0/css/bootstrap-toggle.min.css')
        ->after('https://maxcdn.bootstrapcdn.com/bootstrap/3.3.1/css/bootstrap.min.css')
        ->load();

    XeFrontend::js('https://gitcdn.github.io/bootstrap-toggle/2.2.0/js/bootstrap-toggle.min.js')
        ->appendTo('head')
        ->after('https://maxcdn.bootstrapcdn.com/bootstrap/3.2.0/js/bootstrap.min.js')
        ->load();

    XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')
        ->appendTo('head')
        ->load();
@endphp

<form
        id="__xe_toggleMenu_{{ $typeIdable }}_{{ $instanceId }}"
        class="form-horizontal"
        method="post"
        action="{{ route('manage.toggleMenu.setting') }}"
>
    <input
            type="hidden"
            name="_token"
            value="{{ csrf_token() }}"
    />
    <input
            type="hidden"
            name="type"
            value="{{ $type }}"
    />
    @if ($instanceId !== null)
        <input
                type="hidden"
                name="instanceId"
                value="{{ $instanceId }}"
        />

        <div class="checkbox" style="margin-bottom: 10px;">
            <label>
                <input
                        type="checkbox"
                        name="inherit"
                        value="1"
                        @checked($inherit)
                /> {{ xe_trans('xe::inheritMode') }}
            </label>
        </div>
    @endif

    <div class="table-responsive item-setting">
        <table class="table table-sortable">
            <colgroup>
                <col width="200">
                <col>
                <col>
            </colgroup>
            <tbody>
                @forelse($items as $key => $data)
                    @if ($data['item'] != 1)
                        @php
                            $itemTitle = $data['item']::getTitle();
                            $toggleControlId =
                                'toggle-menu-item-' . md5($type . '|' . $instanceId . '|' . $key);
                            $toggleTitleId = $toggleControlId . '-label';
                            $toggleDescriptionId = $toggleControlId . '-description';
                        @endphp

                        <tr>
                            <td>
                                    <span class="btn handler" aria-hidden="true"><i
                                                class="xi-drag-vertical"
                                        ></i></span>
                                <button
                                        type="button"
                                        class="btn btn-default btn-xs toggle-menu-move-up"
                                        aria-label="{{ xe_trans('xe::toggleMenuItemMoveUpLabel', ['item' => $itemTitle]) }}"
                                >
                                        <span aria-hidden="true">
                                            ↑
                                        </span>
                                </button>

                                <button
                                        type="button"
                                        class="btn btn-default btn-xs toggle-menu-move-down"
                                        aria-label="{{ xe_trans('xe::toggleMenuItemMoveDownLabel', ['item' => $itemTitle]) }}"
                                >
                                        <span aria-hidden="true">
                                            ↓
                                        </span>
                                </button>
                                <em
                                        id="{{ $toggleTitleId }}"
                                        class="item-title"
                                >
                                    {{ $itemTitle }}
                                </em>
                            </td>
                            <td>
                                    <span
                                            id="{{ $toggleDescriptionId }}"
                                            class="item-subtext"
                                    >
                                        {{ $data['item']::getDescription() }}
                                    </span>
                            </td>
                            <td>
                                <div class="xe-btn-toggle pull-right">
                                    <label>
                                            <span
                                                    class="sr-only"
                                            >
                                                {{ xe_trans('xe::toggleMenuItemActivationLabel', ['item' => $itemTitle]) }}
                                            </span>
                                        <input
                                                id="{{ $toggleControlId }}"
                                                aria-labelledby="{{ $toggleTitleId }}"
                                                aria-describedby="{{ $toggleDescriptionId }}"
                                                type="checkbox"
                                                name="items[]"
                                                value="{{ $key }}"
                                                @checked($data['activated'])
                                        />
                                        <span class="toggle"></span>
                                    </label>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td>{{ xe_trans('xe::noMenu') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pull-right" style="margin-top: 10px;">
        <button type="submit" class="btn btn-primary btn-lg">
            {{ xe_trans('xe::save') }}
        </button>
    </div>

</form>

<script type="text/javascript">
    $(function () {
        var $form = $(document.getElementById({{ Js::from('__xe_toggleMenu_' . $typeIdable . '_' . $instanceId) }}));
        if ($form.data('xeToggleMenuReady')) return;
        $form.data('xeToggleMenuReady', true);
        var $sortableBody = $form.find('.table-sortable tbody');

        $sortableBody.sortable({
            handle: '.handler',
            cancel: '',
            update: function() {
                updateMoveButtons();
            },
            start: function(e, ui) {
                ui.placeholder.height(ui.helper.outerHeight());
                ui.placeholder.css("display", "table-row");
                ui.helper.css("display", "table");
            },
            stop: function(e, ui) {
                ui.item.css("display", "table-row");
            }
        }).disableSelection();

        function updateMoveButtons() {
            var inherited = $form.find('input[name="inherit"]:checkbox').is(':checked');
            var $rows = $sortableBody.children('tr');

            $rows.each(function(index) {
                var $row = $(this);
                $row.find('.toggle-menu-move-up').prop('disabled', inherited || index === 0);
                $row.find('.toggle-menu-move-down').prop('disabled', inherited || index === $rows.length - 1);
            });
        }

        $form.on('click', '.toggle-menu-move-up', function() {
            var $row = $(this).closest('tr');
            var $previousRow = $row.prev('tr');

            if (!$previousRow.length) {
                return;
            }

            $row.insertBefore($previousRow);
            updateMoveButtons();
            $row.find('.toggle-menu-move-down').trigger('focus');
        });

        $form.on('click', '.toggle-menu-move-down', function() {
            var $row = $(this).closest('tr');
            var $nextRow = $row.next('tr');

            if (!$nextRow.length) {
                return;
            }

            $row.insertAfter($nextRow);
            updateMoveButtons();
            $row.find('.toggle-menu-move-up').trigger('focus');
        });

        $form.submit(function() {
            $('<input>')
                .attr('type', 'hidden')
                .attr('name', 'redirect')
                .val(location.href)
                .appendTo(this);
        });

        $form.find('input[name="inherit"]:checkbox').change(function() {
            var $checkboxes = $form.find('input:checkbox').not(this);

            if ($(this).is(':checked')) {
                $sortableBody.sortable('disable');
                $checkboxes.prop('disabled', true);
            } else {
                $sortableBody.sortable('enable');
                $checkboxes.prop('disabled', false);
            }

            updateMoveButtons();
        }).triggerHandler('change');

        updateMoveButtons();
    });
</script>
