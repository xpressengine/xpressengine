@use('App\Facades\XeFrontend')

<div id="widgetbox-{{ $id }}">
    @if ($widgetbox)
        <div class="widgetbox-content">
            {!! $presenter->render() !!}
        </div>
        @can('edit', new Xpressengine\Permission\Instance('widgetbox.' . $id))
            <hr>
            <div class="widget-controll">
                <p>
                    <button
                        class="xe-btn widget-controll__btn"
                        type="button"
                        data-widgetbox-editor="{{ route('widgetbox.edit', ['id' => $id]) }}"
                    >
                        <i class="xi-xpressengine" style="user-select: auto;"></i>
                        <span
                            class="widget-controll__btn-label">{{ $link ?? $widgetbox->title . ' ' . xe_trans('xe::editWidgetBox') }}</span>
                    </button>
                </p>
            </div>
        @endcan
    @else
        @if (auth()->user()->isAdmin())
            @php
                XeFrontend::js([
                    'assets/core/xe-ui-component/js/xe-page.js',
                    'assets/core/xe-ui-component/js/xe-form.js',
                ])->load();
            @endphp

            <div class="widget-controll">
                <p>{{ xe_trans('xe::notFoundWidgetBox', ['id' => $id]) }} <a
                        href="#"
                        data-url="{{ route('widgetbox.create', ['id' => $id]) }}"
                        data-toggle="xe-page-modal"
                    >{{ xe_trans('xe::createNow') }}</a></p>
            </div>
        @endif
    @endif
</div>

@php
    XeFrontend::html('widgetbox.preview')->content(
        "
<script>
jQuery(document).off('click.xeWidgetbox', '[data-widgetbox-editor]').on('click.xeWidgetbox', '[data-widgetbox-editor]', function () {
    window.open(this.dataset.widgetboxEditor, 'widgetboxEditor', 'directories=no,titlebar=no,toolbar=no,location=no,status=no,menubar=no,scrollbars=no,resizable=no');
});
window.previewWidgetBox = function (id, html) {
    jQuery(document.getElementById('widgetbox-' + id)).find('.widgetbox-content').html(html);
};
</script>
",
    )->load();
@endphp
