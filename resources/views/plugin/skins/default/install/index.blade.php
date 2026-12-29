@php
    use Xpressengine\Skin\AbstractSkin;

    /**
     * @var class-string<AbstractSkin> $_skin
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

@include('plugin.skins.default.common.installForm', ['bindInstallAction' => true])

<script>
    $(function () {
        $(document).on('click', '.search-group li a', function () {
            $('.search-group')
                .find('input[type="text"]')
                .attr('name', $(this).data('target'));

            $('.search-group').find('.selected-type').text($(this).text());
        });
    });
</script>
