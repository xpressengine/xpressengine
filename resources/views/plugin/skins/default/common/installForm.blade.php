<form
        action="{{ route('settings.plugins.install') }}"
        method="POST"
        id="xe-install-plugin"
>
    @csrf
    <input type="hidden" name="pluginId[]">
</form>

@if ($bindInstallAction)
    <script>
        $(function () {
            $(document).on('click', '.plugin-install', function () {
                const $form = $('#xe-install-plugin');
                const pluginId = $(this).data('target');

                $form.find('[name="pluginId[]"]').val(pluginId);
                $form.submit();
            });
        });
    </script>
@endif
