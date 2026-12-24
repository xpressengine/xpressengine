@php
    /**
     * @var class-string<\Xpressengine\Skin\AbstractSkin> $_skin
     */
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::installPlugin') }}
    </h2>
@endsection

<div class="__xe_plugin_items">
    @include($_skin::view('install.items'))
</div>

<form
        action="{{ route('settings.plugins.install') }}"
        method="POST"
        id="xe-install-plugin"
>
    @csrf
    <input type="hidden" name="pluginId[]">
</form>

<script>
    $(function () {
        $(document).on('click', '.plugin-install', function () {
            const $form = $('#xe-install-plugin');
            const pluginId = $(this).data('target');

            $form.find('[name="pluginId[]"]').val(pluginId);
            $form.submit();
        });

        $(document).on('click', '.search-group li a', function () {
            $('.search-group')
                .find('input[type="text"]')
                .attr('name', $(this).data('target'));

            $('.search-group').find('.selected-type').text($(this).text());
        });
    });
</script>
