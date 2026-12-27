@include('editor._title')

@include('editor._tab', ['_active' => 'tool', 'instanceId' => $instanceId])

@include('editor._toolForm', ['instanceId' => $instanceId])

<script>
    $(function () {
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
